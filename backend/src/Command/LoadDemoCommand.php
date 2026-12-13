<?php

declare(strict_types=1);

namespace App\Command;

use App\Demo\DemoDataset;
use App\Entity\AuditLog;
use App\Entity\EncyclopediaArticle;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Enum\Restitution;
use App\Enum\Visibility;
use App\Repository\DomainRepository;
use App\Repository\KnowledgeNodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Charge le jeu de démonstration FICTIF. Idempotent : les nœuds DEMO-* déjà présents sont ignorés.
 */
#[AsCommand(name: 'riss:demo:load', description: 'Charge le jeu de démonstration fictif (identifiants DEMO-*)')]
final class LoadDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly KnowledgeNodeRepository $nodes,
        private readonly DomainRepository $domains,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $slugger = new AsciiSlugger('fr');
        $created = 0;
        $byId = [];
        foreach (DemoDataset::nodes() as $row) {
            $node = $this->nodes->findOneBy(['businessId' => $row['id']]);
            if (null === $node) {
                $node = new KnowledgeNode(
                    $row['id'],
                    NodeType::from($row['type']),
                    $row['title'],
                    'demo-'.strtolower((string) $slugger->slug($row['title'])),
                    Origin::IA,
                    Restitution::NEW,
                    EpistemicStatus::INV,
                );
                $node->setSummary($row['summary']);
                $node->setPrimaryDomain($this->domains->findOneBy(['code' => $row['domain']]));
                $node->setVisibility(Visibility::PUBLIC);
                $node->setProvenanceRaw(['fixture' => 'demo', 'note' => 'Données fictives de démonstration']);
                $this->em->persist($node);
                ++$created;
            }
            $byId[substr($row['id'], 5)] = $node;
        }
        $this->em->flush();

        $relations = 0;
        foreach (DemoDataset::relations() as [$s, $t, $type, $status]) {
            $exists = $this->em->getRepository(KnowledgeRelation::class)->findOneBy(['source' => $byId[$s], 'targetNode' => $byId[$t]]);
            if (null !== $exists) {
                continue;
            }
            $type = RelationType::from($type);
            $r = KnowledgeRelation::toNode($byId[$s], $byId[$t], $type, $type->isCausal() || RelationType::MAY_CAUSE === $type ? RelationDirection::DIRECTED : RelationDirection::UNSPECIFIED, Origin::IA, EpistemicStatus::from($status));
            $r->setDescription('Relation de démonstration : piste thématique, aucune causalité affirmée.');
            $this->em->persist($r);
            ++$relations;
        }

        $articleRepo = $this->em->getRepository(EncyclopediaArticle::class);
        if (null === $articleRepo->findOneBy(['businessId' => 'ART-DEMO-G001'])) {
            $article = new EncyclopediaArticle('ART-DEMO-G001', $byId['G001'], 'Pollution maritime (démonstration)', 'demo-pollution-maritime');
            $article->setSubtitle('Chapitre pilote fictif');
            $article->setVisibility(Visibility::PUBLIC);
            $article->revise(DemoDataset::pilotArticle(), 'jeu de démonstration', 'Création');
            $this->em->persist($article);
        }
        $this->em->persist(new AuditLog('demo.load', 'Dataset', 'DEMO', 'console', ['nodes' => $created, 'relations' => $relations]));
        $this->em->flush();

        $io->success(sprintf('Démonstration chargée : %d nœud(s) et %d relation(s) ajoutés.', $created, $relations));

        return Command::SUCCESS;
    }
}
