<?php

declare(strict_types=1);

namespace App\Command;

use App\Import\CorpusImporter;
use App\Import\ImportException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Importe un fichier JSON produit par scripts/corpus/parse_lot_md.py.
 * Le fichier reste hors du dépôt (L9) ; les nœuds importés sont DRAFT et PRIVATE.
 */
#[AsCommand(name: 'riss:corpus:import', description: 'Importe un JSON de corpus converti (schémas 0.2.0 et 0.3.0), à blanc par défaut.')]
final class ImportCorpusCommand extends Command
{
    public function __construct(private readonly CorpusImporter $importer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Chemin du JSON converti (hors dépôt)')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Écrire en base ; sans cette option, import à blanc')
            ->addOption('actor', null, InputOption::VALUE_REQUIRED, 'Auteur de l\'import consigné dans le journal', 'console')
            ->addOption('replace-version', null, InputOption::VALUE_NONE, 'Remplacer la version active d\'un lot déjà importé (met à jour les nœuds DRAFT, ne supprime rien)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');
        if (!is_file($file) || !is_readable($file)) {
            $io->error('Fichier introuvable ou illisible.');

            return Command::FAILURE;
        }
        try {
            $data = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            if (!\is_array($data)) {
                throw new ImportException('Le fichier ne contient pas un objet JSON.');
            }
            /** @var array<string, mixed> $data */
            $apply = (bool) $input->getOption('apply');
            $report = $this->importer->import($data, !$apply, (string) $input->getOption('actor'), (bool) $input->getOption('replace-version'));
        } catch (\JsonException $e) {
            $io->error('JSON invalide : '.$e->getMessage());

            return Command::FAILURE;
        } catch (ImportException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        if ('ALREADY_APPLIED' === $report['status']) {
            $io->success('Ce fichier a déjà été importé (même empreinte) : rien à faire.');

            return Command::SUCCESS;
        }
        $skipped = \is_array($report['relationsSkipped']) ? $report['relationsSkipped'] : [];
        $warnings = \is_array($report['warnings']) ? $report['warnings'] : [];
        $io->table(['Élément', 'Nombre'], [
            ['Nœuds créés', $report['nodesCreated']],
            ['Nœuds déjà présents', $report['nodesExisting']],
            ['Nœuds mis à jour (nouvelle version)', $report['nodesUpdated'] ?? 0],
            ['Nœuds protégés (non DRAFT)', \is_array($report['nodesProtected'] ?? null) ? \count($report['nodesProtected']) : 0],
            ['Nœuds absents de la nouvelle version', \is_array($report['nodesAbsentFromNewVersion'] ?? null) ? \count($report['nodesAbsentFromNewVersion']) : 0],
            ['Propositions et pistes créées', $report['proposalsCreated']],
            ['Alias créés', $report['aliasesCreated']],
            ['Relations créées', $report['relationsCreated']],
            ['dont suspendues', $report['relationsSuspended']],
            ['Relations déjà présentes', $report['relationsExisting']],
            ['Relations écartées', \count($skipped)],
            ['Avertissements', \count($warnings)],
        ]);
        if ($output->isVerbose()) {
            $io->listing(array_map('strval', [...$warnings, ...$skipped]));
        }
        'DRY_RUN' === $report['status']
            ? $io->note('Import à blanc : aucune donnée écrite. Relancer avec --apply pour importer.')
            : $io->success('Import appliqué. Tous les éléments sont en DRAFT et PRIVATE.');

        return Command::SUCCESS;
    }
}
