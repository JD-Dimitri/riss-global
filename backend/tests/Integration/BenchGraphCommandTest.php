<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\KnowledgeNode;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/** La mesure synthétique (CA40) ne laisse aucune donnée derrière elle. */
final class BenchGraphCommandTest extends DatabaseTestCase
{
    public function testSyntheticBenchmarkRollsBackEverything(): void
    {
        $kernel = self::$kernel;
        \assert(null !== $kernel);
        $before = $this->em->getRepository(KnowledgeNode::class)->count([]);
        $tester = new CommandTester((new Application($kernel))->find('riss:bench:graph'));

        self::assertSame(0, $tester->execute(['--sizes' => '20,60', '--runs' => '1']));

        $display = $tester->getDisplay();
        self::assertStringContainsString('transaction annulée', $display);
        self::assertMatchesRegularExpression('/^\s*60\s+\d+/m', $display);
        $this->em->clear();
        self::assertSame($before, $this->em->getRepository(KnowledgeNode::class)->count([]));
        self::assertNull($this->em->getRepository(KnowledgeNode::class)->findOneBy(['businessId' => 'BENCH-000001']));
    }

    public function testInvalidSizesAreRefused(): void
    {
        $kernel = self::$kernel;
        \assert(null !== $kernel);
        $tester = new CommandTester((new Application($kernel))->find('riss:bench:graph'));

        self::assertSame(1, $tester->execute(['--sizes' => '0,-5']));
    }
}
