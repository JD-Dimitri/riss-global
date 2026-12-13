<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\KnowledgeNode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<KnowledgeNode>
 */
class KnowledgeNodeRepository extends ServiceEntityRepository
{
    public const MAX_DEPTH = 4;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, KnowledgeNode::class);
    }

    public function findOneByBusinessIdOrAlias(string $identifier): ?KnowledgeNode
    {
        $node = $this->findOneBy(['businessId' => $identifier]);
        if (null !== $node) {
            return $node;
        }

        return $this->createQueryBuilder('n')
            ->innerJoin('n.aliases', 'a')
            ->andWhere('a.alias = :alias')
            ->setParameter('alias', $identifier)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Voisinage d'un nœud par CTE récursive bornée (relations actives entre nœuds, dans les deux sens).
     *
     * @return array<string, int> identifiant UUID (RFC 4122) => profondeur minimale
     */
    public function neighbourhoodDepths(Uuid $origin, int $depth, bool $publicOnly, int $maxNodes = 500): array
    {
        $depth = max(0, min($depth, self::MAX_DEPTH));
        $sql = <<<'SQL'
            WITH RECURSIVE walk(node_id, depth) AS (
                SELECT CAST(:origin AS uuid), 0
                UNION
                SELECT CASE WHEN r.source_id = w.node_id THEN r.target_node_id ELSE r.source_id END, w.depth + 1
                FROM walk w
                JOIN knowledge_relation r
                  ON r.active AND r.target_node_id IS NOT NULL
                 AND (r.source_id = w.node_id OR r.target_node_id = w.node_id)
                WHERE w.depth < :depth
            )
            SELECT w.node_id AS id, MIN(w.depth) AS depth
            FROM walk w
            JOIN knowledge_node n ON n.id = w.node_id
            WHERE (:publicOnly = false OR n.visibility = 'PUBLIC')
            GROUP BY w.node_id
            ORDER BY MIN(w.depth), w.node_id
            LIMIT :maxNodes
            SQL;

        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative($sql, [
            'origin' => $origin->toRfc4122(),
            'depth' => $depth,
            'publicOnly' => $publicOnly,
            'maxNodes' => $maxNodes,
        ], [
            'publicOnly' => \Doctrine\DBAL\ParameterType::BOOLEAN,
            'depth' => \Doctrine\DBAL\ParameterType::INTEGER,
            'maxNodes' => \Doctrine\DBAL\ParameterType::INTEGER,
        ]);

        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['id']] = (int) $row['depth'];
        }

        return $result;
    }
}
