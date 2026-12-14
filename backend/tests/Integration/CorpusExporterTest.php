<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\KnowledgeNode;
use App\Enum\Visibility;
use App\Export\CorpusExporter;
use App\Import\CorpusImporter;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Export JSON (CA29) sur l'exemple FICTIF importé : la portée publique n'expose aucun DRAFT ni provenance brute,
 * la portée privée porte le marqueur de confidentialité et ne s'écrit jamais dans le dépôt (L9).
 */
final class CorpusExporterTest extends DatabaseTestCase
{
    private CorpusExporter $exporter;

    protected function setUp(): void
    {
        parent::setUp();
        $importer = self::getContainer()->get(CorpusImporter::class);
        \assert($importer instanceof CorpusImporter);
        $path = \dirname(__DIR__, 3).'/data/schemas/examples/corpus-lot.example.json';
        $data = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($data));
        /** @var array<string, mixed> $data */
        $data['contentHash'] = 'e7a0f00000000001';
        $importer->import($data, false, 'test');
        $exporter = self::getContainer()->get(CorpusExporter::class);
        \assert($exporter instanceof CorpusExporter);
        $this->exporter = $exporter;
    }

    /**
     * @param array<string, mixed> $export
     *
     * @return list<array<string, mixed>>
     */
    private static function nodes(array $export): array
    {
        \assert(\is_array($export['nodes']));

        /** @var list<array<string, mixed>> */
        return $export['nodes'];
    }

    public function testPublicScopeExcludesDraftCorpus(): void
    {
        $export = $this->exporter->export();

        self::assertSame('public', $export['scope']);
        self::assertArrayNotHasKey('confidentiality', $export);
        $ids = array_column(self::nodes($export), 'id');
        self::assertNotContains('RISS-B001', $ids);
        self::assertSame([], array_filter(self::nodes($export), static fn (array $n): bool => 'PUBLIC' !== $n['visibility']));
    }

    public function testPublicScopeFollowsVisibility(): void
    {
        $node = $this->em->getRepository(KnowledgeNode::class)->findOneBy(['businessId' => 'RISS-E001']);
        \assert(null !== $node);
        $node->setVisibility(Visibility::PUBLIC);
        $this->em->flush();

        $nodes = self::nodes($this->exporter->export());
        $e001 = array_values(array_filter($nodes, static fn (array $n): bool => 'RISS-E001' === $n['id']));
        self::assertCount(1, $e001);
        self::assertArrayNotHasKey('provenanceRaw', $e001[0]);
        self::assertArrayNotHasKey('investigations', $e001[0]);
    }

    public function testPrivateScopeKeepsAxesProvenanceAndSuspensions(): void
    {
        $export = $this->exporter->export(CorpusExporter::SCOPE_PRIVATE, new \DateTimeImmutable('2026-12-13T12:00:00+01:00'));

        self::assertSame(CorpusExporter::CONFIDENTIALITY, $export['confidentiality']);
        self::assertSame('2026-12-13T12:00:00+01:00', $export['exportedAt']);
        $b001 = array_values(array_filter(self::nodes($export), static fn (array $n): bool => 'RISS-B001' === $n['id']))[0];
        self::assertSame('DRAFT', $b001['validationStatus']);
        self::assertSame('PRIVATE', $b001['visibility']);
        self::assertSame('HIST', $b001['restitution']);
        self::assertSame('INV', $b001['epistemicStatus']);
        self::assertSame('LOT-91', $b001['lotId']);
        self::assertIsArray($b001['provenanceRaw']);
        $c008 = array_values(array_filter(self::nodes($export), static fn (array $n): bool => 'RISS-C008' === $n['id']))[0];
        self::assertSame('RISS-X008', $c008['aliases'][0]['id'] ?? null);
        \assert(\is_array($export['relations']));
        $suspended = array_filter($export['relations'], static fn (mixed $r): bool => \is_array($r) && false === $r['active']);
        self::assertCount(1, $suspended);
        self::assertSame('L7', array_values($suspended)[0]['suspension']['decision'] ?? null);
    }

    public function testUnknownScopeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->exporter->export('tout');
    }

    public function testPrivateExportIsNeverWrittenInsideTheRepository(): void
    {
        $kernel = self::$kernel;
        \assert(null !== $kernel);
        $command = (new Application($kernel))->find('riss:corpus:export');
        $projectDir = $kernel->getProjectDir();

        $inside = new CommandTester($command);
        self::assertSame(1, $inside->execute(['file' => $projectDir.'/var/export-prive.json', '--include-private' => true]));
        self::assertFileDoesNotExist($projectDir.'/var/export-prive.json');
        self::assertStringContainsString('L9', $inside->getDisplay());

        $target = sys_get_temp_dir().'/riss-export-test-'.bin2hex(random_bytes(4)).'.json';
        $outside = new CommandTester($command);
        try {
            self::assertSame(0, $outside->execute(['file' => $target, '--include-private' => true]));
            $written = json_decode((string) file_get_contents($target), true, 512, \JSON_THROW_ON_ERROR);
            self::assertIsArray($written);
            self::assertSame('private', $written['scope']);
            self::assertSame(1, (new CommandTester($command))->execute(['file' => $target]), 'Pas d\'écrasement sans --force.');
        } finally {
            @unlink($target);
        }
    }
}
