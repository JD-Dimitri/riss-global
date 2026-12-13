<?php

declare(strict_types=1);

namespace App\Command;

use App\Export\CorpusExporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Exporte le graphe en JSON (CA29). Portée publique par défaut ; --include-private exporte aussi les DRAFT et la
 * provenance brute, et refuse alors d'écrire dans le dossier du projet (L9).
 */
#[AsCommand(name: 'riss:corpus:export', description: 'Exporte le graphe en JSON (public par défaut).')]
final class ExportCorpusCommand extends Command
{
    public function __construct(
        private readonly CorpusExporter $exporter,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Fichier JSON à écrire')
            ->addOption('include-private', null, InputOption::VALUE_NONE, 'Inclure le corpus privé (DRAFT, provenance brute) ; écriture hors du projet obligatoire')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Écraser un fichier existant');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');
        $private = (bool) $input->getOption('include-private');
        $dir = realpath(\dirname($file));
        if (false === $dir) {
            $io->error('Dossier de destination introuvable.');

            return Command::FAILURE;
        }
        $repoRoot = $this->repositoryRoot();
        if ($private && ($dir === $repoRoot || str_starts_with($dir.'/', rtrim($repoRoot, '/').'/'))) {
            $io->error('Export privé refusé dans le dossier du projet : le corpus ne doit jamais entrer dans le dépôt (L9).');

            return Command::FAILURE;
        }
        $target = $dir.'/'.basename($file);
        if (is_file($target) && !$input->getOption('force')) {
            $io->error('Le fichier existe déjà ; utiliser --force pour l\'écraser.');

            return Command::FAILURE;
        }

        $export = $this->exporter->export($private ? CorpusExporter::SCOPE_PRIVATE : CorpusExporter::SCOPE_PUBLIC);
        file_put_contents($target, json_encode($export, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR)."\n");
        if ($private) {
            @chmod($target, 0600);
        }
        /** @var array<string, int> $stats */
        $stats = $export['stats'];
        $io->success(\sprintf('Export %s : %d domaines, %d nœuds, %d relations.', $private ? 'privé' : 'public', $stats['domains'], $stats['nodes'], $stats['relations']));

        return Command::SUCCESS;
    }

    /** Racine du dépôt Git qui contient le projet, sinon le dossier du projet lui-même. */
    private function repositoryRoot(): string
    {
        $project = realpath($this->projectDir) ?: $this->projectDir;
        for ($dir = $project; \dirname($dir) !== $dir; $dir = \dirname($dir)) {
            if (file_exists($dir.'/.git')) {
                return $dir;
            }
        }

        return $project;
    }
}
