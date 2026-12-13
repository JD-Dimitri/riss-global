<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Presenter;
use App\Editor\ArticleContentValidator;
use App\Entity\AuditLog;
use App\Entity\Domain;
use App\Entity\EncyclopediaArticle;
use App\Entity\KnowledgeRelation;
use App\Entity\User;
use App\Enum\EpistemicStatus;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Export\CorpusExporter;
use App\Repository\EncyclopediaArticleRepository;
use App\Repository\KnowledgeNodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Espace de rédaction (F4). Réservé à ROLE_EDITOR ; toute écriture exige le jeton CSRF.
 * Chaque modification crée une révision (ajout seul) ; la visibilité et les statuts ne changent pas ici.
 */
#[Route('/api/v1/editor')]
#[IsGranted('ROLE_EDITOR')]
final class EditorController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EncyclopediaArticleRepository $articles,
        private readonly KnowledgeNodeRepository $nodes,
        private readonly ArticleContentValidator $validator,
        private readonly CorpusExporter $exporter,
        private readonly ValidatorInterface $constraints,
    ) {
    }

    /** Export JSON du graphe public (CA29). Le corpus privé ne passe jamais par le réseau : commande riss:corpus:export. */
    #[Route('/export', name: 'api_v1_editor_export', methods: ['GET'])]
    public function export(): JsonResponse
    {
        $response = new JsonResponse($this->exporter->export(CorpusExporter::SCOPE_PUBLIC));
        $response->headers->set('Content-Disposition', 'attachment; filename="riss-global-export-public.json"');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /** Statuts admis à la création : aucune relation n'entre comme fait établi (FE), qui relève de la relecture. */
    private const RELATION_STATUSES = [EpistemicStatus::FR, EpistemicStatus::HYP, EpistemicStatus::CTR, EpistemicStatus::INV, EpistemicStatus::INC];

    /**
     * Création d'une relation (CA09). Toujours DRAFT et d'origine collaborative ; une relation causale exige une
     * justification ; pas de doublon (source, cible, type) ; jamais FE à la création.
     */
    #[Route('/relations', name: 'api_v1_editor_relation_create', methods: ['POST'])]
    public function createRelation(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $body = $this->body($request);
        $source = $this->nodes->findOneByBusinessIdOrAlias($this->string($body, 'source', 64)) ?? throw new UnprocessableEntityHttpException('Nœud source inconnu.');
        $type = RelationType::tryFrom($this->string($body, 'type', 32)) ?? throw new UnprocessableEntityHttpException('Type de relation inconnu.');
        $epistemic = EpistemicStatus::tryFrom($this->optional($body, 'epistemicStatus', 8) ?? 'HYP');
        if (null === $epistemic || !\in_array($epistemic, self::RELATION_STATUSES, true)) {
            throw new UnprocessableEntityHttpException('Statut épistémique refusé à la création : FR, HYP, CTR, INV ou INC (FE relève de la relecture).');
        }
        $justification = $this->optional($body, 'justification', 4000);
        if ($type->isCausal() && null === $justification) {
            throw new UnprocessableEntityHttpException('Une relation causale exige une justification.');
        }
        $targetKind = $this->optional($body, 'targetKind', 16) ?? 'entry';
        $target = $this->string($body, 'target', 64);
        if ('domain' === $targetKind) {
            $domain = $this->em->getRepository(Domain::class)->findOneBy(['code' => $target]) ?? throw new UnprocessableEntityHttpException('Domaine cible inconnu.');
            $criteria = ['source' => $source, 'type' => $type, 'targetNode' => null, 'targetDomain' => $domain];
            $relation = KnowledgeRelation::toDomain($source, $domain, $type, Origin::COLLABORATIVE, $epistemic);
        } elseif ('entry' === $targetKind) {
            $node = $this->nodes->findOneByBusinessIdOrAlias($target) ?? throw new UnprocessableEntityHttpException('Nœud cible inconnu.');
            $direction = RelationDirection::tryFrom($this->optional($body, 'direction', 16) ?? 'DIRECTED') ?? throw new UnprocessableEntityHttpException('Direction inconnue.');
            $criteria = ['source' => $source, 'type' => $type, 'targetNode' => $node, 'targetDomain' => null];
            $relation = KnowledgeRelation::toNode($source, $node, $type, $direction, Origin::COLLABORATIVE, $epistemic);
        } else {
            throw new UnprocessableEntityHttpException('targetKind : entry ou domain.');
        }
        if (null !== $this->em->getRepository(KnowledgeRelation::class)->findOneBy($criteria)) {
            throw new ConflictHttpException('Cette relation existe déjà (même source, cible et type).');
        }
        $relation->setDescription($this->optional($body, 'description', 2000));
        $relation->setJustification($justification);
        $violations = $this->constraints->validate($relation);
        if (\count($violations) > 0) {
            throw new UnprocessableEntityHttpException((string) $violations->get(0)->getMessage());
        }
        $this->em->persist($relation);
        $this->em->persist(new AuditLog('relation.create', 'KnowledgeRelation', $relation->getId()->toRfc4122(), $user->getEmail(), [
            'source' => $source->getBusinessId(), 'target' => $target, 'type' => $type->value, 'epistemicStatus' => $epistemic->value,
        ]));
        $this->em->flush();

        return new JsonResponse(Presenter::relation($relation), 201);
    }

    #[Route('/articles/{id}', name: 'api_v1_editor_article', methods: ['GET'], requirements: ['id' => '[A-Za-z0-9-]{1,200}'])]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse($this->present($this->article($id)));
    }

    #[Route('/articles', name: 'api_v1_editor_article_create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $body = $this->body($request);
        $nodeId = $this->string($body, 'node', 64);
        $node = $this->nodes->findOneByBusinessIdOrAlias($nodeId) ?? throw new UnprocessableEntityHttpException('Nœud inconnu.');
        $businessId = 'ART-'.$node->getBusinessId();
        if (null !== $this->articles->findOneBy(['businessId' => $businessId])) {
            throw new ConflictHttpException('Un article existe déjà pour ce nœud.');
        }
        $article = new EncyclopediaArticle($businessId, $node, $this->string($body, 'title', 300), $node->getSlug());
        $article->setSubtitle($this->optional($body, 'subtitle', 300));
        $article->revise($this->validator->normalize($body['content'] ?? null), $user->getDisplayName(), $this->optional($body, 'comment', 500) ?? 'Création');
        $this->em->persist($article);
        $this->em->persist(new AuditLog('article.create', 'EncyclopediaArticle', $businessId, $user->getEmail(), ['revision' => 1]));
        $this->em->flush();

        return new JsonResponse($this->present($article), 201);
    }

    #[Route('/articles/{id}', name: 'api_v1_editor_article_update', methods: ['PUT'], requirements: ['id' => '[A-Za-z0-9-]{1,200}'])]
    public function update(string $id, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $article = $this->article($id);
        $body = $this->body($request);
        $base = $body['baseRevision'] ?? null;
        if (!\is_int($base)) {
            throw new UnprocessableEntityHttpException('baseRevision (entier) est obligatoire.');
        }
        if ($base !== $article->getCurrentRevisionNumber()) {
            throw new ConflictHttpException(\sprintf('L\'article a été modifié entre-temps (révision %d). Rechargez avant d\'enregistrer.', $article->getCurrentRevisionNumber()));
        }
        $article->setTitle($this->string($body, 'title', 300));
        $article->setSubtitle($this->optional($body, 'subtitle', 300));
        $article->revise($this->validator->normalize($body['content'] ?? null), $user->getDisplayName(), $this->optional($body, 'comment', 500));
        $this->em->persist(new AuditLog('article.revise', 'EncyclopediaArticle', $article->getBusinessId(), $user->getEmail(), ['revision' => $article->getCurrentRevisionNumber()]));
        $this->em->flush();

        return new JsonResponse($this->present($article));
    }

    /** @return array<string, mixed> */
    private function present(EncyclopediaArticle $a): array
    {
        return Presenter::article($a) + ['visibility' => $a->getVisibility()->value, 'nodeTitle' => $a->getNode()->getTitle()];
    }

    private function article(string $id): EncyclopediaArticle
    {
        return $this->articles->findOneBy(['businessId' => $id]) ?? throw new NotFoundHttpException('Article introuvable.');
    }

    /** @return array<string, mixed> */
    private function body(Request $request): array
    {
        try {
            $data = json_decode($request->getContent(), true, 64, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('JSON invalide.');
        }
        if (!\is_array($data)) {
            throw new BadRequestHttpException('Objet JSON attendu.');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /** @param array<string, mixed> $b */
    private function string(array $b, string $key, int $max): string
    {
        $v = $this->optional($b, $key, $max);

        return $v ?? throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » obligatoire.', $key));
    }

    /** @param array<string, mixed> $b */
    private function optional(array $b, string $key, int $max): ?string
    {
        $v = $b[$key] ?? null;
        if (null === $v) {
            return null;
        }
        if (!\is_string($v) || mb_strlen($v) > $max) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » invalide ou trop long.', $key));
        }
        $v = trim($v);

        return '' === $v ? null : $v;
    }
}
