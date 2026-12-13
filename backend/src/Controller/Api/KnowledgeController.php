<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\GraphService;
use App\Api\Pagination;
use App\Api\Presenter;
use App\Entity\EncyclopediaArticle;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Entity\Methodology;
use App\Enum\NodeType;
use App\Enum\Visibility;
use App\Repository\DomainRepository;
use App\Repository\EncyclopediaArticleRepository;
use App\Repository\KnowledgeNodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API publique en lecture (F3). Seuls les contenus de visibilité PUBLIC sont exposés :
 * un nœud privé répond 404, comme un nœud inexistant.
 */
#[Route('/api/v1', methods: ['GET'])]
final class KnowledgeController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly KnowledgeNodeRepository $nodes,
        private readonly DomainRepository $domains,
        private readonly EncyclopediaArticleRepository $articles,
        private readonly GraphService $graph,
    ) {
    }

    #[Route('/domains', name: 'api_v1_domains')]
    public function domains(): JsonResponse
    {
        $list = $this->domains->findBy([], ['sortOrder' => 'ASC']);

        return new JsonResponse(['items' => array_map(Presenter::domain(...), $list)]);
    }

    #[Route('/methodologies', name: 'api_v1_methodologies')]
    public function methodologies(): JsonResponse
    {
        $list = $this->em->getRepository(Methodology::class)->findBy([], ['code' => 'ASC']);

        return new JsonResponse(['items' => array_map(Presenter::methodology(...), $list)]);
    }

    #[Route('/nodes', name: 'api_v1_nodes')]
    public function nodes(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        $qb = $this->nodes->createQueryBuilder('n')
            ->andWhere('n.visibility = :pub')->setParameter('pub', Visibility::PUBLIC)
            ->orderBy('n.businessId', 'ASC')
            ->setFirstResult($p->offset())->setMaxResults($p->limit);
        $domain = $request->query->get('domain');
        if (\is_string($domain) && '' !== $domain) {
            $qb->innerJoin('n.domains', 'd')->andWhere('d.code = :code')->setParameter('code', $domain);
        }
        $type = $request->query->get('type');
        if (\is_string($type) && '' !== $type) {
            $nodeType = NodeType::tryFrom($type) ?? throw new BadRequestHttpException('Type de nœud inconnu.');
            $qb->andWhere('n.nodeType = :type')->setParameter('type', $nodeType);
        }
        $paginator = new Paginator($qb);
        $items = [];
        foreach ($paginator as $n) {
            $items[] = Presenter::nodeSummary($n);
        }

        return new JsonResponse($p->envelope($items, \count($paginator)));
    }

    #[Route('/nodes/{id}', name: 'api_v1_node', requirements: ['id' => '[A-Za-z0-9-]{1,200}'])]
    public function node(string $id): JsonResponse
    {
        $node = $this->publicNode($id);
        $data = Presenter::node($node);
        if ($node->getBusinessId() !== $id) {
            $data['resolvedFrom'] = $id; // alias : ancien slug ou identifiant historique
        }
        $article = $this->articles->findOneBy(['node' => $node, 'visibility' => Visibility::PUBLIC]);
        $data['article'] = null === $article ? null : Presenter::article($article, false);

        return new JsonResponse($data);
    }

    #[Route('/nodes/{id}/relations', name: 'api_v1_node_relations', requirements: ['id' => '[A-Za-z0-9-]{1,200}'])]
    public function nodeRelations(string $id): JsonResponse
    {
        $node = $this->publicNode($id);
        /** @var list<KnowledgeRelation> $relations */
        $relations = $this->em->createQueryBuilder()
            ->select('r')->from(KnowledgeRelation::class, 'r')
            ->leftJoin('r.targetNode', 't')
            ->where('r.active = true')
            ->andWhere('r.source = :n OR r.targetNode = :n')
            ->andWhere('t.id IS NULL OR t.visibility = :pub')
            ->setParameter('n', $node)->setParameter('pub', Visibility::PUBLIC)
            ->getQuery()->getResult();
        $relations = array_values(array_filter($relations, static fn (KnowledgeRelation $r) => $r->getSource()->isPublic()));

        return new JsonResponse(['node' => $node->getBusinessId(), 'items' => array_map(Presenter::relation(...), $relations)]);
    }

    #[Route('/relations/{uuid}', name: 'api_v1_relation', requirements: ['uuid' => '[0-9a-f-]{36}'])]
    public function relation(string $uuid): JsonResponse
    {
        $r = $this->em->find(KnowledgeRelation::class, $uuid);
        $target = $r?->getTargetNode();
        if (null === $r || !$r->isActive() || !$r->getSource()->isPublic() || (null !== $target && !$target->isPublic())) {
            throw new NotFoundHttpException('Relation introuvable.');
        }

        return new JsonResponse(Presenter::relation($r));
    }

    #[Route('/graph', name: 'api_v1_graph')]
    public function graph(Request $request): JsonResponse
    {
        $domain = $request->query->get('domain');
        $limit = min(GraphService::DEFAULT_GLOBAL_LIMIT, max(1, $request->query->getInt('limit', GraphService::DEFAULT_GLOBAL_LIMIT)));

        return new JsonResponse($this->graph->global(\is_string($domain) && '' !== $domain ? $domain : null, $limit));
    }

    #[Route('/graph/neighborhood', name: 'api_v1_graph_neighborhood')]
    public function neighbourhood(Request $request): JsonResponse
    {
        $id = $request->query->get('node');
        if (!\is_string($id) || '' === $id) {
            throw new BadRequestHttpException('Paramètre « node » obligatoire.');
        }
        $depth = $request->query->getInt('depth', 1);
        $max = min(1000, max(1, $request->query->getInt('limit', 300)));

        return new JsonResponse($this->graph->neighbourhood($this->publicNode($id), $depth, $max));
    }

    #[Route('/graph/statistics', name: 'api_v1_graph_statistics')]
    public function statistics(): JsonResponse
    {
        return new JsonResponse($this->graph->statistics());
    }

    #[Route('/articles', name: 'api_v1_articles')]
    public function articleList(Request $request): JsonResponse
    {
        $p = Pagination::fromRequest($request);
        $qb = $this->articles->createQueryBuilder('a')
            ->innerJoin('a.node', 'n')
            ->andWhere('a.visibility = :pub')->andWhere('n.visibility = :pub')
            ->setParameter('pub', Visibility::PUBLIC)
            ->orderBy('a.title', 'ASC')->addOrderBy('a.businessId', 'ASC')
            ->setFirstResult($p->offset())->setMaxResults($p->limit);
        $paginator = new Paginator($qb);
        $items = [];
        foreach ($paginator as $a) {
            $items[] = Presenter::article($a, false);
        }

        return new JsonResponse($p->envelope($items, \count($paginator)));
    }

    #[Route('/articles/{id}', name: 'api_v1_article', requirements: ['id' => '[A-Za-z0-9-]{1,200}'])]
    public function article(string $id): JsonResponse
    {
        return new JsonResponse(Presenter::article($this->publicArticle($id)));
    }

    #[Route('/articles/{id}/revisions', name: 'api_v1_article_revisions', requirements: ['id' => '[A-Za-z0-9-]{1,200}'])]
    public function revisions(string $id): JsonResponse
    {
        $a = $this->publicArticle($id);
        $items = array_map(static fn ($r) => Presenter::revision($r, false), $a->getRevisions()->toArray());

        return new JsonResponse(['article' => $a->getBusinessId(), 'items' => array_values($items)]);
    }

    #[Route('/articles/{id}/revisions/{number}', name: 'api_v1_article_revision', requirements: ['id' => '[A-Za-z0-9-]{1,200}', 'number' => '\d{1,6}'])]
    public function revision(string $id, int $number): JsonResponse
    {
        foreach ($this->publicArticle($id)->getRevisions() as $r) {
            if ($r->getNumber() === $number) {
                return new JsonResponse(Presenter::revision($r, true));
            }
        }
        throw new NotFoundHttpException('Révision introuvable.');
    }

    #[Route('/search', name: 'api_v1_search')]
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query->get('q', ''));
        if (mb_strlen($q) < 2 || mb_strlen($q) > 200) {
            throw new BadRequestHttpException('La recherche doit contenir entre 2 et 200 caractères.');
        }
        $p = Pagination::fromRequest($request, 20);
        $sql = <<<'SQL'
            SELECT n.business_id,
                   ts_rank(to_tsvector('french', n.title || ' ' || coalesce(n.summary, '')), plainto_tsquery('french', :q)) AS rank
            FROM knowledge_node n
            WHERE n.visibility = 'PUBLIC'
              AND (to_tsvector('french', n.title || ' ' || coalesce(n.summary, '')) @@ plainto_tsquery('french', :q)
                   OR n.title ILIKE :like OR n.business_id ILIKE :like)
            ORDER BY (upper(n.business_id) = upper(:q)) DESC, rank DESC, n.business_id
            SQL;
        $like = '%'.addcslashes($q, '%_\\').'%';
        $conn = $this->em->getConnection();
        $total = (int) $conn->fetchOne("SELECT COUNT(*) FROM ($sql) s", ['q' => $q, 'like' => $like]);
        $ids = $conn->fetchFirstColumn($sql.' LIMIT '.$p->limit.' OFFSET '.$p->offset(), ['q' => $q, 'like' => $like]);
        $byId = [];
        foreach ([] === $ids ? [] : $this->nodes->findBy(['businessId' => $ids]) as $n) {
            $byId[$n->getBusinessId()] = $n;
        }
        $items = [];
        foreach ($ids as $bid) {
            if (isset($byId[$bid])) {
                $items[] = Presenter::nodeSummary($byId[$bid]);
            }
        }

        return new JsonResponse(['query' => $q] + $p->envelope($items, $total));
    }

    private function publicNode(string $id): KnowledgeNode
    {
        $node = $this->nodes->findOneByBusinessIdOrAlias($id);
        if (null === $node || !$node->isPublic()) {
            throw new NotFoundHttpException('Nœud introuvable.');
        }

        return $node;
    }

    private function publicArticle(string $id): EncyclopediaArticle
    {
        $a = $this->articles->findOneBy(['businessId' => $id]);
        if (null === $a || !$a->isPublic() || !$a->getNode()->isPublic()) {
            throw new NotFoundHttpException('Article introuvable.');
        }

        return $a;
    }
}
