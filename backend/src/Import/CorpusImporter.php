<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\AuditLog;
use App\Entity\Domain;
use App\Entity\ImportBatch;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Entity\NodeAlias;
use App\Enum\AliasKind;
use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Enum\Restitution;
use App\Enum\ValidationStatus;
use App\Enum\Visibility;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Import en base du JSON produit par le convertisseur de corpus (schémas 0.2.0 et 0.3.0, contrat docs/import/CORPUS-IMPORT-CONTRACT.md).
 *
 * Règles :
 * - tout est importé en DRAFT et en PRIVATE (la publication est un acte éditorial séparé, L6/L9) ;
 * - aucun statut n'est promu : FE ou VALIDATED dans le fichier entraînent un refus ;
 * - idempotent : un fichier déjà appliqué (même contentHash) n'est pas rejoué, un nœud existant n'est pas modifié,
 *   une relation identique (source, cible, type) n'est pas dupliquée ;
 * - le mode à blanc exécute tout dans une transaction annulée et ne conserve que le rapport (ImportBatch DRY_RUN) ;
 * - une seule version active par lot : une autre version d'un lot déjà appliqué est refusée, sauf remplacement
 *   explicite. Le remplacement met à jour les entrées encore DRAFT, ajoute les nouvelles entrées et relations, ne
 *   supprime rien (les entrées absentes de la nouvelle version sont signalées) et ne touche jamais une entrée
 *   dont la validation a progressé.
 */
final class CorpusImporter
{
    public const SCHEMA_VERSION = '0.3.0';
    public const SUPPORTED_SCHEMAS = ['0.2.0', '0.3.0'];

    /** @var array<string, KnowledgeNode> */
    private array $nodes = [];

    /** @var array<string, Domain> */
    private array $domains = [];

    /** @var array<string, true> */
    private array $relationKeys = [];

    /** @var array<string, true> lots dont la version est remplacée dans l'import en cours */
    private array $replacing = [];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed> rapport
     */
    public function import(array $data, bool $dryRun, string $actor, bool $replaceVersion = false): array
    {
        $this->validateEnvelope($data);
        $this->nodes = [];
        $this->relationKeys = [];
        $hash = self::str($data, 'contentHash');
        /** @var list<array<string, mixed>> $lots */
        $lots = self::list($data, 'lots');
        $lotIds = array_map(static fn (array $l): string => self::str($l, 'lotId'), $lots);
        $lotVersions = [];
        foreach ($lots as $l) {
            $lotVersions[self::str($l, 'lotId')] = \is_string($l['lotVersion'] ?? null) ? $l['lotVersion'] : null;
        }

        $already = $this->em->getRepository(ImportBatch::class)->findOneBy(['contentHash' => $hash, 'mode' => 'APPLIED']);
        if (null !== $already) {
            return ['status' => 'ALREADY_APPLIED', 'contentHash' => $hash, 'batch' => $already->getId()->toRfc4122()];
        }

        $replaced = $this->checkActiveVersions($lotVersions, $replaceVersion);
        $this->replacing = array_fill_keys(array_keys($replaced), true);

        $report = [
            'status' => $dryRun ? 'DRY_RUN' : 'APPLIED',
            'contentHash' => $hash,
            'lots' => $lotIds,
            'nodesCreated' => 0,
            'nodesExisting' => 0,
            'proposalsCreated' => 0,
            'aliasesCreated' => 0,
            'relationsCreated' => 0,
            'relationsSuspended' => 0,
            'relationsExisting' => 0,
            'relationsSkipped' => [],
            'warnings' => [],
            'lotVersions' => $lotVersions,
            'versionReplacements' => $replaced,
            'nodesUpdated' => 0,
            'nodesProtected' => [],
            'nodesAbsentFromNewVersion' => [],
        ];

        $this->em->beginTransaction();
        try {
            $this->loadDomains();
            foreach (self::list($data, 'nodes') as $entry) {
                $this->importEntry($entry, $report);
            }
            $this->reportAbsentEntries($data, $report);
            foreach (self::list($data, 'proposals') as $proposal) {
                $this->importProposal($proposal, $report);
            }
            $this->em->flush();
            foreach (self::list($data, 'relations') as $relation) {
                $this->importRelation($relation, $report);
            }
            foreach (self::list($data, 'proposals') as $proposal) {
                $this->linkProposal($proposal, $report);
            }
            $this->em->flush();

            if ($dryRun) {
                $this->em->rollback();
                $this->em->clear();
            } else {
                $this->em->persist(new AuditLog('corpus.import', 'ImportBatch', $hash, $actor, ['lots' => $lotIds]));
                $this->em->flush();
                $this->em->commit();
            }
        } catch (\Throwable $e) {
            if ($this->em->getConnection()->isTransactionActive()) {
                $this->em->rollback();
            }
            throw $e;
        }

        $batch = new ImportBatch(self::SCHEMA_VERSION, $hash, $lotIds, $dryRun ? 'DRY_RUN' : 'APPLIED', $report, $actor);
        $this->em->persist($batch);
        $this->em->flush();
        $report['batch'] = $batch->getId()->toRfc4122();

        return $report;
    }

    /**
     * Version active de chaque lot = dernière version appliquée. Une autre version est refusée sans remplacement explicite.
     *
     * @param array<string, string|null> $incoming
     *
     * @return array<string, array{from: string|null, to: string|null}>
     */
    private function checkActiveVersions(array $incoming, bool $replaceVersion): array
    {
        $active = [];
        $batches = $this->em->getRepository(ImportBatch::class)->findBy(['mode' => 'APPLIED'], ['createdAt' => 'ASC']);
        foreach ($batches as $batch) {
            $report = $batch->getReport();
            /** @var array<string, string|null> $versions */
            $versions = \is_array($report['lotVersions'] ?? null) ? $report['lotVersions'] : array_fill_keys($batch->getLotIds(), null);
            foreach ($versions as $lot => $version) {
                $active[$lot] = $version;
            }
        }
        $replaced = [];
        foreach ($incoming as $lot => $version) {
            if (!\array_key_exists($lot, $active) || (null !== $version && $active[$lot] === $version)) {
                continue;
            }
            if (!$replaceVersion) {
                throw new ImportException(\sprintf('Fichier refusé : %s est déjà appliqué en version %s ; la version %s exige un remplacement explicite (--replace-version). Aucun import cumulatif.', $lot, $active[$lot] ?? 'inconnue', $version ?? 'inconnue'));
            }
            $replaced[$lot] = ['from' => $active[$lot], 'to' => $version];
        }

        return $replaced;
    }

    /**
     * Entrées d'un lot remplacé absentes de la nouvelle version : signalées, jamais supprimées.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $report
     */
    private function reportAbsentEntries(array $data, array &$report): void
    {
        if ([] === $this->replacing) {
            return;
        }
        $incoming = [];
        foreach (self::list($data, 'nodes') as $n) {
            $incoming[self::str($n, 'id')] = true;
        }
        foreach (array_keys($this->replacing) as $lot) {
            foreach ($this->em->getRepository(KnowledgeNode::class)->findBy(['sourceLot' => $lot]) as $node) {
                if (NodeType::KNOWLEDGE === $node->getNodeType() && !isset($incoming[$node->getBusinessId()])) {
                    $report['nodesAbsentFromNewVersion'][] = $node->getBusinessId();
                }
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function validateEnvelope(array $data): void
    {
        if ('riss.corpus.lot' !== ($data['kind'] ?? null) || !\in_array($data['schemaVersion'] ?? null, self::SUPPORTED_SCHEMAS, true)) {
            throw new ImportException('Fichier refusé : schéma attendu riss.corpus.lot '.implode(' ou ', self::SUPPORTED_SCHEMAS).'.');
        }
        if ('PRIVATE_NOT_FOR_PUBLIC_REPOSITORY' !== ($data['confidentiality'] ?? null)) {
            throw new ImportException('Fichier refusé : marqueur de confidentialité absent.');
        }
        $hash = $data['contentHash'] ?? null;
        if (!\is_string($hash) || 1 !== preg_match('/^[0-9a-f]{16,64}$/', $hash)) {
            throw new ImportException('Fichier refusé : contentHash absent ou invalide.');
        }
        foreach (['nodes', 'proposals', 'relations'] as $key) {
            foreach (self::list($data, $key) as $item) {
                if ('DRAFT' !== ($item['validationStatus'] ?? null)) {
                    throw new ImportException(\sprintf('Fichier refusé : statut de validation non DRAFT dans « %s » (aucune promotion à l\'import).', $key));
                }
                if ('FE' === ($item['epistemicStatus'] ?? null)) {
                    throw new ImportException(\sprintf('Fichier refusé : statut FE dans « %s » (un fait établi exige une validation sourcée).', $key));
                }
            }
        }
    }

    private function loadDomains(): void
    {
        $this->domains = [];
        foreach ($this->em->getRepository(Domain::class)->findAll() as $d) {
            $this->domains[$d->getCode()] = $d;
        }
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $report
     */
    private function importEntry(array $entry, array &$report): void
    {
        $id = self::str($entry, 'id');
        /** @var array<string, mixed> $prov */
        $prov = \is_array($entry['provenance'] ?? null) ? $entry['provenance'] : [];
        $existing = $this->findNode($id);
        if (null !== $existing) {
            ++$report['nodesExisting'];
            $lot = self::optional($entry, 'lotId');
            if (null !== $lot && isset($this->replacing[$lot]) && $existing->getSourceLot() === $lot) {
                if (ValidationStatus::DRAFT !== $existing->getValidationStatus()) {
                    // Une entrée relue ou validée n'est jamais remplacée par une reconstruction (V2.0 §25.3).
                    $report['nodesProtected'][] = $id;

                    return;
                }
                $existing->setTitle(self::truncate(self::str($entry, 'title'), 500));
                $existing->setSummary(self::optional($entry, 'workingDefinition'));
                $existing->setInvestigations(self::optional($entry, 'investigations'));
                $existing->setProvenanceRaw(self::provenanceRaw($entry, $prov) + ['previous' => $existing->getProvenanceRaw()]);
                ++$report['nodesUpdated'];
            }

            return;
        }
        $node = new KnowledgeNode(
            $id,
            NodeType::tryFrom(self::str($entry, 'nodeType')) ?? NodeType::KNOWLEDGE,
            self::truncate(self::str($entry, 'title'), 500),
            self::slug($id),
            Origin::tryFrom((string) ($prov['origin'] ?? '')) ?? Origin::UNKNOWN,
            Restitution::tryFrom((string) ($prov['restitution'] ?? '')) ?? Restitution::UNKNOWN,
            EpistemicStatus::tryFrom(self::str($entry, 'epistemicStatus')) ?? EpistemicStatus::INV,
        );
        $node->setValidationStatus(ValidationStatus::DRAFT);
        $node->setVisibility(Visibility::PRIVATE);
        $node->setSummary(self::optional($entry, 'workingDefinition'));
        $node->setInvestigations(self::optional($entry, 'investigations'));
        $node->setSourceLot(self::optional($entry, 'lotId'));
        $node->setProvenanceRaw(self::provenanceRaw($entry, $prov));
        $code = self::optional($entry, 'domain');
        if (null !== $code) {
            $domain = $this->domains[$code] ?? null;
            if (null === $domain) {
                $report['warnings'][] = \sprintf('%s : domaine %s absent de la base, nœud importé sans domaine.', $id, $code);
            } else {
                $node->setPrimaryDomain($domain);
                $node->addDomain($domain);
            }
        }
        $this->em->persist($node);
        $this->nodes[$id] = $node;
        ++$report['nodesCreated'];

        foreach (\is_array($entry['aliases'] ?? null) ? $entry['aliases'] : [] as $alias) {
            if (!\is_array($alias) || !\is_string($alias['id'] ?? null)) {
                continue;
            }
            $kind = AliasKind::tryFrom((string) ($alias['kind'] ?? '')) ?? AliasKind::HISTORICAL_ID;
            $na = new NodeAlias($node, $alias['id'], $kind, \is_string($alias['decision'] ?? null) ? $alias['decision'] : null);
            $node->addAlias($na);
            $this->em->persist($na);
            ++$report['aliasesCreated'];
        }
    }

    /**
     * Propositions du fondateur (PL) et pistes (INV) : nœuds distincts, à auditer, jamais présentés comme des faits.
     *
     * @param array<string, mixed> $proposal
     * @param array<string, mixed> $report
     */
    private function importProposal(array $proposal, array &$report): void
    {
        $id = self::str($proposal, 'id');
        if (null !== $this->findNode($id)) {
            ++$report['nodesExisting'];

            return;
        }
        $text = self::str($proposal, 'text');
        /** @var array<string, mixed> $prov */
        $prov = \is_array($proposal['provenance'] ?? null) ? $proposal['provenance'] : [];
        $isInvestigation = 'investigation' === ($proposal['nodeType'] ?? null);
        $node = new KnowledgeNode(
            $id,
            $isInvestigation ? NodeType::INVESTIGATION : NodeType::PROPOSITION,
            self::truncate($text, 200),
            self::slug($id),
            Origin::tryFrom((string) ($prov['origin'] ?? '')) ?? Origin::UNKNOWN,
            Restitution::tryFrom((string) ($prov['restitution'] ?? '')) ?? Restitution::UNKNOWN,
            $isInvestigation ? EpistemicStatus::INV : EpistemicStatus::PL,
        );
        $node->setValidationStatus(ValidationStatus::DRAFT);
        $node->setVisibility(Visibility::PRIVATE);
        $node->setSummary($text);
        $node->setSourceLot(self::optional($proposal, 'lotId'));
        $node->setProvenanceRaw([
            'provenance' => $prov,
            'formulation' => $proposal['formulation'] ?? null,
            'requiredReviews' => $proposal['requiredReviews'] ?? [],
            'raw' => $proposal['raw'] ?? null,
        ]);
        $this->em->persist($node);
        $this->nodes[$id] = $node;
        ++$report['proposalsCreated'];
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $report
     */
    private function importRelation(array $r, array &$report): void
    {
        $sourceId = self::str($r, 'source');
        $target = (string) ($r['target'] ?? '');
        $raw = (string) ($r['rawTarget'] ?? $target);
        if ('RESOLVED' !== ($r['resolution'] ?? null) || '' === $target) {
            $report['relationsSkipped'][] = \sprintf('%s → %s : cible non résolue', $sourceId, $raw);

            return;
        }
        $source = $this->findNode($sourceId);
        if (null === $source) {
            $report['relationsSkipped'][] = \sprintf('%s → %s : source absente', $sourceId, $raw);

            return;
        }
        $type = RelationType::tryFrom(self::str($r, 'type'));
        if (null === $type) {
            $report['relationsSkipped'][] = \sprintf('%s → %s : type inconnu', $sourceId, $raw);

            return;
        }
        $epistemic = EpistemicStatus::tryFrom(self::str($r, 'epistemicStatus')) ?? EpistemicStatus::HYP;
        $relation = $this->buildRelation($source, (string) ($r['targetKind'] ?? ''), $target, $type, RelationDirection::tryFrom((string) ($r['direction'] ?? '')) ?? RelationDirection::UNSPECIFIED, $epistemic, $report, $raw);
        if (null === $relation) {
            return;
        }
        $relation->setDescription(self::optional($r, 'note'));
        if (false === ($r['active'] ?? true)) {
            /** @var array<string, mixed> $s */
            $s = \is_array($r['suspension'] ?? null) ? $r['suspension'] : [];
            $relation->suspend((string) ($s['decision'] ?? 'IMPORT'), (string) ($s['reason'] ?? 'Relation suspendue dans le fichier converti.'));
            ++$report['relationsSuspended'];
        }
        $this->em->persist($relation);
        ++$report['relationsCreated'];
    }

    /**
     * Liens candidats d'une proposition vers les entrées et domaines cités (RELATED_TO, hypothèse, jamais causal).
     *
     * @param array<string, mixed> $p
     * @param array<string, mixed> $report
     */
    private function linkProposal(array $p, array &$report): void
    {
        $source = $this->findNode(self::str($p, 'id'));
        if (null === $source) {
            return;
        }
        foreach ([['relatedEntries', 'entry'], ['relatedDomains', 'domain']] as [$key, $kind]) {
            foreach (\is_array($p[$key] ?? null) ? $p[$key] : [] as $target) {
                if (!\is_string($target)) {
                    continue;
                }
                $relation = $this->buildRelation($source, $kind, $target, RelationType::RELATED_TO, RelationDirection::UNSPECIFIED, EpistemicStatus::HYP, $report, $target);
                if (null !== $relation) {
                    $relation->setDescription('Lien candidat d\'une proposition à auditer, sans assertion causale.');
                    $this->em->persist($relation);
                    ++$report['relationsCreated'];
                }
            }
        }
    }

    /** @param array<string, mixed> $report */
    private function buildRelation(KnowledgeNode $source, string $kind, string $target, RelationType $type, RelationDirection $direction, EpistemicStatus $epistemic, array &$report, string $raw): ?KnowledgeRelation
    {
        $origin = Origin::IA; // relations candidates produites par le convertisseur, à justifier
        if ('domain' === $kind) {
            $domain = $this->domains[$target] ?? null;
            if (null === $domain) {
                $report['relationsSkipped'][] = \sprintf('%s → %s : domaine absent de la base', $source->getBusinessId(), $raw);

                return null;
            }
            $key = $source->getBusinessId().'|D:'.$target.'|'.$type->value;
            if ($this->relationExists($key, $source, null, $domain, $type, $report)) {
                return null;
            }

            return KnowledgeRelation::toDomain($source, $domain, $type, $origin, $epistemic);
        }
        $targetNode = $this->findNode($target);
        if (null === $targetNode) {
            $report['relationsSkipped'][] = \sprintf('%s → %s : entrée cible absente', $source->getBusinessId(), $raw);

            return null;
        }
        if ($targetNode === $source) {
            $report['relationsSkipped'][] = \sprintf('%s → %s : boucle sur elle-même', $source->getBusinessId(), $raw);

            return null;
        }
        $key = $source->getBusinessId().'|N:'.$targetNode->getBusinessId().'|'.$type->value;
        if ($this->relationExists($key, $source, $targetNode, null, $type, $report)) {
            return null;
        }

        return KnowledgeRelation::toNode($source, $targetNode, $type, $direction, $origin, $epistemic);
    }

    /** @param array<string, mixed> $report */
    private function relationExists(string $key, KnowledgeNode $source, ?KnowledgeNode $node, ?Domain $domain, RelationType $type, array &$report): bool
    {
        if (isset($this->relationKeys[$key])) {
            ++$report['relationsExisting'];

            return true;
        }
        $this->relationKeys[$key] = true;
        $criteria = ['source' => $source, 'type' => $type, 'targetNode' => $node, 'targetDomain' => $domain];
        if (null !== $this->em->getRepository(KnowledgeRelation::class)->findOneBy($criteria)) {
            ++$report['relationsExisting'];

            return true;
        }

        return false;
    }

    private function findNode(string $businessId): ?KnowledgeNode
    {
        if (isset($this->nodes[$businessId])) {
            return $this->nodes[$businessId];
        }
        $node = $this->em->getRepository(KnowledgeNode::class)->findOneBy(['businessId' => $businessId]);
        if (null !== $node) {
            $this->nodes[$businessId] = $node;
        }

        return $node;
    }

    /**
     * Brut conservé à l'import : provenance, statut, texte source et, depuis le schéma 0.3, extensions et notes de champs.
     *
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $prov
     *
     * @return array<string, mixed>
     */
    private static function provenanceRaw(array $entry, array $prov): array
    {
        $raw = ['provenance' => $prov, 'statusRaw' => $entry['statusRaw'] ?? null, 'raw' => $entry['raw'] ?? null];
        foreach (['extensions', 'fieldNotes', 'declaredAxes'] as $key) {
            if (isset($entry[$key])) {
                $raw[$key] = $entry[$key];
            }
        }

        return $raw;
    }

    private static function slug(string $id): string
    {
        return strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $id));
    }

    private static function truncate(string $text, int $max): string
    {
        return mb_strlen($text) <= $max ? $text : rtrim(mb_substr($text, 0, $max - 1)).'…';
    }

    /** @param array<string, mixed> $a */
    private static function str(array $a, string $key): string
    {
        $v = $a[$key] ?? null;
        if (!\is_string($v) || '' === $v) {
            throw new ImportException(\sprintf('Champ « %s » manquant ou invalide.', $key));
        }

        return $v;
    }

    /** @param array<string, mixed> $a */
    private static function optional(array $a, string $key): ?string
    {
        $v = $a[$key] ?? null;

        return \is_string($v) && '' !== trim($v) ? $v : null;
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return list<array<string, mixed>>
     */
    private static function list(array $a, string $key): array
    {
        $v = $a[$key] ?? [];
        if (!\is_array($v)) {
            throw new ImportException(\sprintf('Champ « %s » invalide.', $key));
        }
        /** @var list<array<string, mixed>> $out */
        $out = array_values(array_filter($v, 'is_array'));

        return $out;
    }
}
