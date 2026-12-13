<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\ImportBatch;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Entity\NodeAlias;
use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Restitution;
use App\Enum\ValidationStatus;
use App\Enum\Visibility;
use App\Import\CorpusImporter;
use App\Import\ImportException;

/**
 * Import du JSON converti, sur l'exemple FICTIF du dépôt (data/schemas/examples/corpus-lot.example.json).
 * Aucun lot réel n'est utilisé ni versionné (L9).
 */
final class CorpusImporterTest extends DatabaseTestCase
{
    private CorpusImporter $importer;

    protected function setUp(): void
    {
        parent::setUp();
        $importer = self::getContainer()->get(CorpusImporter::class);
        \assert($importer instanceof CorpusImporter);
        $this->importer = $importer;
    }

    /** @return array<string, mixed> */
    private function example(): array
    {
        $path = \dirname(__DIR__, 3).'/data/schemas/examples/corpus-lot.example.json';
        $data = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($data));
        /** @var array<string, mixed> $data */
        // Empreinte propre au test pour ne jamais croiser un import réel.
        $data['contentHash'] = 'f1c71f0000000001';

        return $data;
    }

    private function node(string $id): ?KnowledgeNode
    {
        return $this->em->getRepository(KnowledgeNode::class)->findOneBy(['businessId' => $id]);
    }

    public function testDryRunWritesNothingButKeepsReport(): void
    {
        $report = $this->importer->import($this->example(), true, 'test');

        self::assertSame('DRY_RUN', $report['status']);
        self::assertSame(4, $report['nodesCreated']);
        self::assertSame(5, $report['proposalsCreated']);
        self::assertNull($this->node('RISS-B001'));
        $batch = $this->em->getRepository(ImportBatch::class)->findOneBy(['contentHash' => 'f1c71f0000000001']);
        self::assertNotNull($batch);
        self::assertSame('DRY_RUN', $batch->getMode());
    }

    public function testApplyImportsDraftPrivateNodesWithAxesPreserved(): void
    {
        $report = $this->importer->import($this->example(), false, 'test');
        self::assertSame('APPLIED', $report['status']);
        $this->em->clear();

        $b001 = $this->node('RISS-B001');
        self::assertNotNull($b001);
        self::assertSame(Visibility::PRIVATE, $b001->getVisibility());
        self::assertSame(ValidationStatus::DRAFT, $b001->getValidationStatus());
        self::assertSame(Restitution::HIST, $b001->getRestitution());
        // HIST ne donne jamais FE (L3) : le statut épistémique reste celui du fichier.
        self::assertSame(EpistemicStatus::INV, $b001->getEpistemicStatus());
        self::assertSame('B', $b001->getPrimaryDomain()?->getCode());
        self::assertSame('LOT-91', $b001->getSourceLot());

        $proposal = $this->node('PL-LOT92-02');
        self::assertNotNull($proposal);
        self::assertSame(NodeType::PROPOSITION, $proposal->getNodeType());
        self::assertSame(EpistemicStatus::PL, $proposal->getEpistemicStatus());
        $investigation = $this->node('INV-LOT92-01');
        self::assertNotNull($investigation);
        self::assertSame(NodeType::INVESTIGATION, $investigation->getNodeType());

        // Alias de collision C008/X008 conservé sans fusion (L5).
        $alias = $this->em->getRepository(NodeAlias::class)->findOneBy(['alias' => 'RISS-X008']);
        self::assertNotNull($alias);
        self::assertSame('RISS-C008', $alias->getNode()->getBusinessId());

        // Lien B008 → W suspendu avec sa raison (L7).
        $b008 = $this->node('RISS-B008');
        self::assertNotNull($b008);
        $suspended = $this->em->getRepository(KnowledgeRelation::class)->findBy(['source' => $b008, 'active' => false]);
        self::assertCount(1, $suspended);
        self::assertSame('L7', $suspended[0]->getSuspensionDecision());
        self::assertSame(1, $report['relationsSuspended']);
    }

    public function testSameFileIsNotAppliedTwice(): void
    {
        $this->importer->import($this->example(), false, 'test');
        $count = $this->em->getRepository(KnowledgeRelation::class)->count([]);

        $second = $this->importer->import($this->example(), false, 'test');

        self::assertSame('ALREADY_APPLIED', $second['status']);
        self::assertSame($count, $this->em->getRepository(KnowledgeRelation::class)->count([]));
    }

    public function testReimportWithNewHashDoesNotDuplicate(): void
    {
        $this->importer->import($this->example(), false, 'test');
        $data = $this->example();
        $data['contentHash'] = 'f1c71f0000000002';

        $report = $this->importer->import($data, false, 'test');

        self::assertSame(0, $report['nodesCreated']);
        self::assertSame(0, $report['proposalsCreated']);
        self::assertSame(0, $report['relationsCreated']);
        self::assertSame(9, $report['nodesExisting']);
    }

    public function testPromotedStatusesAreRefused(): void
    {
        $data = $this->example();
        \assert(\is_array($data['nodes']) && \is_array($data['nodes'][0]));
        $data['nodes'][0]['epistemicStatus'] = 'FE';

        $this->expectException(ImportException::class);
        $this->importer->import($data, true, 'test');
    }

    public function testFileWithoutConfidentialityMarkerIsRefused(): void
    {
        $data = $this->example();
        unset($data['confidentiality']);

        $this->expectException(ImportException::class);
        $this->importer->import($data, true, 'test');
    }
}
