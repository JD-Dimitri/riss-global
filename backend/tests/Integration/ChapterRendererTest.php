<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Edition\ChapterRenderer;
use App\Entity\EncyclopediaArticle;
use App\Enum\Visibility;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/** Document éditorial pilote (CA34) sur le chapitre FICTIF « Pollution maritime » du jeu de démonstration. */
final class ChapterRendererTest extends DatabaseTestCase
{
    private function application(): Application
    {
        $kernel = self::$kernel;
        \assert(null !== $kernel);

        return new Application($kernel);
    }

    private function article(): EncyclopediaArticle
    {
        self::assertSame(0, (new CommandTester($this->application()->find('riss:demo:load')))->execute([]));
        $article = $this->em->getRepository(EncyclopediaArticle::class)->findOneBy(['businessId' => 'ART-DEMO-G001']);
        \assert(null !== $article);

        return $article;
    }

    public function testPilotChapterKeepsAxesStatusesAndPermalink(): void
    {
        $renderer = self::getContainer()->get(ChapterRenderer::class);
        \assert($renderer instanceof ChapterRenderer);

        $md = $renderer->render($this->article(), 'https://exemple.invalid', new \DateTimeImmutable('2026-12-13T18:00:00+01:00'));

        self::assertStringStartsWith('# Pollution maritime (démonstration)', $md);
        self::assertStringContainsString('| Statut épistémique | INV — À investiguer |', $md);
        self::assertStringContainsString('| Lien permanent | https://exemple.invalid/n/DEMO-G001 |', $md);
        self::assertStringContainsString('> Article de démonstration.', $md);
        self::assertStringContainsString('## Hypothèses à tester', $md);
        self::assertStringContainsString('## Bibliographie', $md);
        self::assertStringContainsString('*Section à compléter.*', $md);
        self::assertStringContainsString('## Interdépendances', $md);
        self::assertStringContainsString('| → | MAY_CAUSE | DEMO-A001 — Santé humaine | HYP — Hypothèse | DRAFT |', $md);
        self::assertStringContainsString('| ← | RELATED_TO | DEMO-M001 — Transport maritime |', $md);
        self::assertStringNotContainsString('FE —', $md);
        self::assertStringContainsString('généré le 13/12/2026 à 18:00', $md);
    }

    public function testPrivateArticleIsRefused(): void
    {
        $article = $this->article();
        $article->setVisibility(Visibility::PRIVATE);
        $this->em->flush();

        $tester = new CommandTester($this->application()->find('riss:edition:chapter'));
        self::assertSame(1, $tester->execute(['article' => 'ART-DEMO-G001']));
        self::assertStringContainsString('L9', $tester->getDisplay());
    }

    public function testCommandWritesWithoutOverwriting(): void
    {
        $this->article();
        $target = sys_get_temp_dir().'/riss-chapitre-'.bin2hex(random_bytes(4)).'.md';
        $command = $this->application()->find('riss:edition:chapter');
        try {
            self::assertSame(0, (new CommandTester($command))->execute(['article' => 'ART-DEMO-G001', 'file' => $target]));
            self::assertStringStartsWith('# Pollution maritime', (string) file_get_contents($target));
            self::assertSame(1, (new CommandTester($command))->execute(['article' => 'ART-DEMO-G001', 'file' => $target]));
        } finally {
            @unlink($target);
        }
    }
}
