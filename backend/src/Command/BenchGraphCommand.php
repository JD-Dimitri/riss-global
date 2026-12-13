<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\GraphService;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Enum\Restitution;
use App\Enum\Visibility;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Mesure synthétique du graphe (CA40) : crée des nœuds BENCH-* fictifs et publics dans une transaction
 * toujours annulée, mesure les requêtes du graphe, puis efface tout. Interdite en production.
 */
#[AsCommand(name: 'riss:bench:graph', description: 'Mesure les requêtes du graphe sur 100 à 10 000 nœuds synthétiques (transaction annulée).')]
final class BenchGraphCommand extends Command
{
    private const BATCH = 500;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GraphService $graph,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('sizes', null, InputOption::VALUE_REQUIRED, 'Tailles croissantes, séparées par des virgules', '100,1000,10000')
            ->addOption('links', null, InputOption::VALUE_REQUIRED, 'Relations sortantes par nœud', '3')
            ->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Répétitions par mesure (médiane)', '3');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ('prod' === $this->environment) {
            $io->error('Mesure synthétique interdite en production.');

            return Command::FAILURE;
        }
        $sizes = array_values(array_filter(array_map('intval', explode(',', (string) $input->getOption('sizes'))), static fn (int $s): bool => $s > 0 && $s <= 50_000));
        sort($sizes);
        $links = max(0, min(10, (int) $input->getOption('links')));
        $runs = max(1, min(10, (int) $input->getOption('runs')));
        if ([] === $sizes) {
            $io->error('Tailles invalides (1 à 50 000).');

            return Command::FAILURE;
        }
        if (null !== $this->em->getRepository(KnowledgeNode::class)->findOneBy(['businessId' => 'BENCH-000001'])) {
            $io->error('Des nœuds BENCH-* existent déjà : rien n\'est fait.');

            return Command::FAILURE;
        }

        mt_srand(42);
        $rows = [];
        /** @var list<\Symfony\Component\Uid\Uuid> $ids */
        $ids = [];
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($sizes as $size) {
                $insertStart = hrtime(true);
                $relations = $this->grow($ids, $size, $links);
                $insertMs = (hrtime(true) - $insertStart) / 1e6;
                $this->em->clear();

                $global = $this->median($runs, fn () => $this->graph->global(null, $size));
                $capped = $this->median($runs, fn () => $this->graph->global(null, GraphService::DEFAULT_GLOBAL_LIMIT));
                $origin = $this->em->find(KnowledgeNode::class, $ids[intdiv(\count($ids), 2)]);
                \assert(null !== $origin);
                $hood2 = $this->median($runs, fn () => $this->graph->neighbourhood($origin, 2, 1000));
                $hood4 = $this->median($runs, fn () => $this->graph->neighbourhood($origin, 4, 1000));

                $rows[] = [
                    $size,
                    $relations,
                    \sprintf('%.0f', $insertMs),
                    \sprintf('%.0f (%s)', $global['ms'], self::kb($global['bytes'])),
                    \sprintf('%.0f (%s)', $capped['ms'], self::kb($capped['bytes'])),
                    \sprintf('%.0f (%d nœuds)', $hood2['ms'], $hood2['nodes']),
                    \sprintf('%.0f (%d nœuds)', $hood4['ms'], $hood4['nodes']),
                    \sprintf('%.0f', memory_get_peak_usage(true) / 1048576),
                ];
                $this->em->clear();
            }
        } finally {
            $connection->rollBack();
            $this->em->clear();
        }

        $io->title('Graphe synthétique BENCH-* (transaction annulée, rien n\'est conservé)');
        $io->table(['Nœuds', 'Relations', 'Insertion (ms)', '/graph complet ms (JSON)', '/graph plafonné 2 000 ms (JSON)', 'Voisinage p2 ms', 'Voisinage p4 ms', 'Mémoire max (Mo)'], $rows);
        $io->note(\sprintf('Médiane de %d passages, %d relation(s) sortante(s) par nœud, PHP %s, environnement %s.', $runs, $links, \PHP_VERSION, $this->environment));

        return Command::SUCCESS;
    }

    /**
     * @param list<\Symfony\Component\Uid\Uuid> $ids
     */
    private function grow(array &$ids, int $size, int $links): int
    {
        $created = 0;
        for ($i = \count($ids) + 1; $i <= $size; ++$i) {
            $id = \sprintf('BENCH-%06d', $i);
            $node = new KnowledgeNode($id, NodeType::CONCEPT, 'Nœud synthétique '.$i, strtolower($id), Origin::IA, Restitution::NEW, EpistemicStatus::HYP);
            $node->setVisibility(Visibility::PUBLIC);
            $this->em->persist($node);
            $existing = \count($ids);
            for ($k = 0; $k < $links && $existing > 0; ++$k) {
                $target = $this->em->getReference(KnowledgeNode::class, $ids[mt_rand(0, $existing - 1)]);
                \assert(null !== $target);
                $this->em->persist(KnowledgeRelation::toNode($node, $target, RelationType::RELATED_TO, RelationDirection::UNSPECIFIED, Origin::IA, EpistemicStatus::HYP));
                ++$created;
            }
            $ids[] = $node->getId();
            if (0 === $i % self::BATCH) {
                $this->em->flush();
                $this->em->clear();
            }
        }
        $this->em->flush();

        return (int) $this->em->getConnection()->fetchOne("SELECT COUNT(*) FROM knowledge_relation r JOIN knowledge_node n ON n.id = r.source_id WHERE n.business_id LIKE 'BENCH-%'");
    }

    /**
     * @param callable(): array<string, mixed> $fn
     *
     * @return array{ms: float, bytes: int, nodes: int}
     */
    private function median(int $runs, callable $fn): array
    {
        $times = [];
        $result = [];
        for ($r = 0; $r < $runs; ++$r) {
            $this->em->clear();
            $start = hrtime(true);
            $result = $fn();
            $times[] = (hrtime(true) - $start) / 1e6;
        }
        sort($times);
        $nodes = \is_array($result['nodes'] ?? null) ? \count($result['nodes']) : 0;

        return ['ms' => $times[intdiv(\count($times), 2)], 'bytes' => \strlen((string) json_encode($result)), 'nodes' => $nodes];
    }

    private static function kb(int $bytes): string
    {
        return $bytes >= 1048576 ? \sprintf('%.1f Mo', $bytes / 1048576) : \sprintf('%.0f Ko', $bytes / 1024);
    }
}
