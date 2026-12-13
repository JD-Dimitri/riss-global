<?php

declare(strict_types=1);

namespace App\Command;

use App\Edition\ChapterRenderer;
use App\Repository\EncyclopediaArticleRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Génère le document éditorial pilote (CA34) : un article public en chapitre Markdown. */
#[AsCommand(name: 'riss:edition:chapter', description: 'Rend un article public en chapitre Markdown imprimable (document pilote).')]
final class EditionChapterCommand extends Command
{
    public function __construct(
        private readonly EncyclopediaArticleRepository $articles,
        private readonly ChapterRenderer $renderer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('article', InputArgument::REQUIRED, 'Identifiant de l\'article (ex. ART-DEMO-G001)')
            ->addArgument('file', InputArgument::OPTIONAL, 'Fichier Markdown à écrire ; sans fichier, sortie standard')
            ->addOption('base-url', null, InputOption::VALUE_REQUIRED, 'Adresse publique pour le lien permanent', '')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Écraser un fichier existant');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $article = $this->articles->findOneBy(['businessId' => (string) $input->getArgument('article')]);
        if (null === $article) {
            $io->error('Article introuvable.');

            return Command::FAILURE;
        }
        try {
            $markdown = $this->renderer->render($article, (string) $input->getOption('base-url'));
        } catch (\DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
        $file = $input->getArgument('file');
        if (!\is_string($file) || '' === $file) {
            $output->write($markdown, false, OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }
        if (is_file($file) && !$input->getOption('force')) {
            $io->error('Le fichier existe déjà ; utiliser --force pour l\'écraser.');

            return Command::FAILURE;
        }
        file_put_contents($file, $markdown);
        $io->success(\sprintf('Chapitre écrit : %s', $file));

        return Command::SUCCESS;
    }
}
