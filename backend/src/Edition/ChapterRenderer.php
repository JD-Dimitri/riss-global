<?php

declare(strict_types=1);

namespace App\Edition;

use App\Entity\EncyclopediaArticle;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Enum\Restitution;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Document éditorial pilote (CA34) : un article public rendu en chapitre Markdown imprimable, avec ses
 * interdépendances publiques, les quatre axes séparés et le lien permanent. Aucun contenu privé (L9), pas de lien
 * permanent pour une reconstruction (L6), aucun statut n'est promu : chaque relation garde son statut épistémique.
 * Le format définitif des éditions (PDF, DOCX, EPUB) relève du MVP02.
 */
final class ChapterRenderer
{
    public const FORMAT_VERSION = 'chapitre-pilote 0.1';

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function render(EncyclopediaArticle $article, string $baseUrl = '', ?\DateTimeImmutable $now = null): string
    {
        if (!$article->isPublic() || !$article->getNode()->isPublic()) {
            throw new \DomainException('Seul un article public, rattaché à un nœud public, peut devenir un chapitre (L9).');
        }
        $node = $article->getNode();
        $revision = $article->getCurrentRevision();
        $out = [];
        $out[] = '# '.self::inline($article->getTitle());
        if (null !== $article->getSubtitle()) {
            $out[] = '';
            $out[] = '*'.self::inline($article->getSubtitle()).'*';
        }
        $out[] = '';
        $out[] = '| Élément | Valeur |';
        $out[] = '|---|---|';
        $out[] = '| Entrée | '.self::cell($node->getBusinessId().' — '.$node->getTitle()).' |';
        $out[] = '| Domaine | '.self::cell($node->getPrimaryDomain() ? $node->getPrimaryDomain()->getCode().' — '.$node->getPrimaryDomain()->getLabel() : 'non rattaché').' |';
        $out[] = '| Origine | '.$node->getOrigin()->value.' |';
        $out[] = '| Restitution | '.$node->getRestitution()->value.' |';
        $out[] = '| Statut épistémique | '.$node->getEpistemicStatus()->value.' — '.$node->getEpistemicStatus()->label().' |';
        $out[] = '| Validation | '.$node->getValidationStatus()->value.' |';
        $out[] = '| Statut éditorial / scientifique | '.$article->getEditorialStatus()->value.' / '.$article->getScientificStatus()->value.' |';
        $out[] = '| Révision | '.(null !== $revision ? $revision->getNumber().' du '.$revision->getCreatedAt()->format('d/m/Y') : 'aucune').' |';
        if (Restitution::REC === $node->getRestitution()) {
            $out[] = '| Lien permanent | aucun : reconstruction (L6) |';
        } else {
            $out[] = '| Lien permanent | '.self::cell(rtrim($baseUrl, '/').'/n/'.rawurlencode($node->getBusinessId())).' |';
        }
        $out[] = '';

        foreach ($revision?->getContent()['sections'] ?? [] as $section) {
            if (!\is_array($section)) {
                continue;
            }
            $type = \is_string($section['type'] ?? null) ? $section['type'] : 'text';
            $title = \is_string($section['title'] ?? null) ? $section['title'] : null;
            $text = \is_string($section['text'] ?? null) ? $section['text'] : null;
            /** @var list<mixed> $items */
            $items = \is_array($section['items'] ?? null) ? array_values($section['items']) : [];
            if ('notice' === $type) {
                $out[] = '> '.self::inline((string) $text);
                $out[] = '';
                continue;
            }
            if (null !== $title) {
                $out[] = '## '.self::inline($title);
                $out[] = '';
            }
            if (null !== $text) {
                $out[] = self::inline($text);
                $out[] = '';
            }
            foreach ($items as $item) {
                $out[] = '- '.self::inline((string) (\is_scalar($item) ? $item : ''));
            }
            if ([] !== $items) {
                $out[] = '';
            } elseif (null === $text) {
                $out[] = '*Section à compléter.*';
                $out[] = '';
            }
        }

        $relations = $this->publicRelations($node);
        $out[] = '## Interdépendances';
        $out[] = '';
        if ([] === $relations) {
            $out[] = '*Aucune relation publique.*';
        } else {
            $out[] = 'Chaque relation garde son statut ; aucune n\'est présentée comme causale sans statut explicite.';
            $out[] = '';
            $out[] = '| Sens | Relation | Avec | Statut épistémique | Validation |';
            $out[] = '|---|---|---|---|---|';
            foreach ($relations as $r) {
                $outgoing = $r->getSource() === $node;
                $other = $outgoing ? ($r->getTargetNode() ?? null) : $r->getSource();
                $with = null !== $other
                    ? $other->getBusinessId().' — '.$other->getTitle()
                    : 'domaine '.($r->getTargetDomain()?->getCode() ?? '?');
                $out[] = \sprintf('| %s | %s%s | %s | %s — %s | %s |',
                    $outgoing ? '→' : '←',
                    $r->getType()->value,
                    $r->getType()->isCausal() ? ' (causale)' : '',
                    self::cell($with),
                    $r->getEpistemicStatus()->value,
                    $r->getEpistemicStatus()->label(),
                    $r->getValidationStatus()->value,
                );
            }
        }
        $out[] = '';
        $out[] = '---';
        $out[] = '';
        $out[] = \sprintf('*Document éditorial pilote généré le %s, heure de Paris (%s). Article %s. Contenu publié tel quel, sans promotion de statut.*',
            ($now ?? new \DateTimeImmutable())->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m/Y à H:i'),
            self::FORMAT_VERSION,
            $article->getBusinessId(),
        );

        return implode("\n", $out)."\n";
    }

    /** @return list<KnowledgeRelation> */
    private function publicRelations(KnowledgeNode $node): array
    {
        /** @var list<KnowledgeRelation> $relations */
        $relations = $this->em->createQueryBuilder()
            ->select('r')
            ->from(KnowledgeRelation::class, 'r')
            ->where('r.active = true')
            ->andWhere('r.source = :n OR r.targetNode = :n')
            ->setParameter('n', $node)
            ->orderBy('r.type', 'ASC')
            ->getQuery()->getResult();

        return array_values(array_filter($relations, static function (KnowledgeRelation $r): bool {
            $target = $r->getTargetNode();

            return $r->getSource()->isPublic() && (null === $target || $target->isPublic());
        }));
    }

    /** Texte sur une ligne, sans HTML brut. */
    private static function inline(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
    }

    private static function cell(string $text): string
    {
        return str_replace('|', '\|', self::inline($text));
    }
}
