<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Enum\Visibility;
use App\Repository\KnowledgeNodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Construit les graphes renvoyés à RISS NEURAL. La taille d'un nœud est son degré
 * (nombre de relations actives visibles) : une mesure de connectivité, pas d'importance morale.
 */
final class GraphService
{
    public const DEFAULT_GLOBAL_LIMIT = 2000;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly KnowledgeNodeRepository $nodes,
    ) {
    }

    /** @return array<string, mixed> */
    public function neighbourhood(KnowledgeNode $origin, int $depth, int $maxNodes): array
    {
        $depths = $this->nodes->neighbourhoodDepths($origin->getId(), $depth, true, $maxNodes);
        $uuids = array_map(static fn (string $id) => Uuid::fromString($id), array_keys($depths));
        /** @var list<KnowledgeNode> $found */
        $found = [] === $uuids ? [] : $this->nodes->findBy(['id' => $uuids]);
        $graph = $this->build($found);
        foreach ($graph['nodes'] as &$n) {
            $uuid = $n['_uuid'];
            $n['depth'] = $depths[$uuid] ?? null;
        }
        unset($n);
        $graph['focus'] = $origin->getBusinessId();
        $graph['depth'] = min($depth, KnowledgeNodeRepository::MAX_DEPTH);

        return $this->strip($graph);
    }

    /** @return array<string, mixed> */
    public function global(?string $domainCode, int $limit): array
    {
        $qb = $this->nodes->createQueryBuilder('n')
            ->andWhere('n.visibility = :pub')->setParameter('pub', Visibility::PUBLIC)
            ->orderBy('n.businessId', 'ASC')
            ->setMaxResults($limit);
        if (null !== $domainCode) {
            $qb->innerJoin('n.domains', 'd')->andWhere('d.code = :code')->setParameter('code', $domainCode);
        }
        /** @var list<KnowledgeNode> $found */
        $found = $qb->getQuery()->getResult();

        return $this->strip($this->build($found));
    }

    /** @return array<string, int> */
    public function statistics(): array
    {
        $c = $this->em->getConnection();

        return [
            'publicNodes' => (int) $c->fetchOne("SELECT COUNT(*) FROM knowledge_node WHERE visibility = 'PUBLIC'"),
            'publicRelations' => (int) $c->fetchOne(<<<'SQL'
                SELECT COUNT(*) FROM knowledge_relation r
                JOIN knowledge_node s ON s.id = r.source_id AND s.visibility = 'PUBLIC'
                LEFT JOIN knowledge_node t ON t.id = r.target_node_id
                WHERE r.active AND (r.target_node_id IS NULL OR t.visibility = 'PUBLIC')
                SQL),
            'domains' => (int) $c->fetchOne("SELECT COUNT(*) FROM domain WHERE status = 'VALIDATED'"),
        ];
    }

    /**
     * @param list<KnowledgeNode> $nodes
     *
     * @return array{nodes: list<array<string, mixed>>, links: list<array<string, mixed>>, metric: array<string, string>}
     */
    private function build(array $nodes): array
    {
        $byId = [];
        foreach ($nodes as $n) {
            if ($n->isPublic()) {
                $byId[$n->getId()->toRfc4122()] = $n;
            }
        }
        $links = [];
        $degree = array_fill_keys(array_keys($byId), 0);
        if ([] !== $byId) {
            /** @var list<KnowledgeRelation> $relations */
            $relations = $this->em->createQueryBuilder()
                ->select('r', 's', 't')
                ->from(KnowledgeRelation::class, 'r')
                ->join('r.source', 's')
                ->join('r.targetNode', 't')
                ->where('r.active = true')
                ->andWhere('s.id IN (:ids) AND t.id IN (:ids)')
                ->setParameter('ids', array_map(static fn (KnowledgeNode $n) => $n->getId(), array_values($byId)))
                ->getQuery()->getResult();
            foreach ($relations as $r) {
                $target = $r->getTargetNode();
                \assert(null !== $target);
                $links[] = [
                    'id' => $r->getId()->toRfc4122(),
                    'source' => $r->getSource()->getBusinessId(),
                    'target' => $target->getBusinessId(),
                    'type' => $r->getType()->value,
                    'direction' => $r->getDirection()->value,
                    'epistemicStatus' => $r->getEpistemicStatus()->value,
                    'validationStatus' => $r->getValidationStatus()->value,
                    'causalClaim' => $r->getType()->isCausal(),
                ];
                ++$degree[$r->getSource()->getId()->toRfc4122()];
                ++$degree[$target->getId()->toRfc4122()];
            }
        }
        $out = [];
        foreach ($byId as $uuid => $n) {
            $out[] = Presenter::nodeSummary($n) + ['_uuid' => $uuid, 'degree' => $degree[$uuid]];
        }

        return [
            'nodes' => $out,
            'links' => $links,
            'metric' => ['size' => 'degree', 'explanation' => 'Taille = nombre de relations visibles ; aucune importance morale ni causale.'],
        ];
    }

    /**
     * @param array<string, mixed> $graph
     *
     * @return array<string, mixed>
     */
    private function strip(array $graph): array
    {
        /** @var list<array<string, mixed>> $nodes */
        $nodes = $graph['nodes'];
        $graph['nodes'] = array_map(static function (array $n): array {
            unset($n['_uuid']);

            return $n;
        }, $nodes);

        return $graph;
    }
}
