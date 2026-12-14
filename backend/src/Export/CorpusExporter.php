<?php

declare(strict_types=1);

namespace App\Export;

use App\Entity\Domain;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Export JSON du graphe (CA29), aligné sur le vocabulaire du schéma d'import.
 *
 * Portée « public » (par défaut) : seuls les nœuds publics, et les relations actives entre éléments publics ;
 * aucune provenance brute, aucun lot source. Portée « private » : tout, y compris les DRAFT et la provenance brute ;
 * le fichier porte alors le marqueur de confidentialité et ne doit jamais entrer dans le dépôt (L9).
 * Les quatre axes (origine, restitution, statut épistémique, validation) sont exportés séparément, sans fusion.
 */
final class CorpusExporter
{
    public const SCHEMA = 'riss.corpus.export';
    public const SCHEMA_VERSION = '0.1.0';
    public const SCOPE_PUBLIC = 'public';
    public const SCOPE_PRIVATE = 'private';
    public const CONFIDENTIALITY = 'CONFIDENTIEL — corpus privé RISS GLOBAL, ne pas versionner ni publier (L9).';

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** @return array<string, mixed> */
    public function export(string $scope = self::SCOPE_PUBLIC, ?\DateTimeImmutable $now = null): array
    {
        if (!\in_array($scope, [self::SCOPE_PUBLIC, self::SCOPE_PRIVATE], true)) {
            throw new \InvalidArgumentException('Portée inconnue : public ou private.');
        }
        $private = self::SCOPE_PRIVATE === $scope;

        /** @var list<Domain> $domains */
        $domains = $this->em->getRepository(Domain::class)->findBy([], ['sortOrder' => 'ASC']);
        /** @var list<KnowledgeNode> $nodes */
        $nodes = $this->em->getRepository(KnowledgeNode::class)->findBy([], ['businessId' => 'ASC']);
        if (!$private) {
            $nodes = array_values(array_filter($nodes, static fn (KnowledgeNode $n): bool => $n->isPublic()));
        }
        /** @var list<KnowledgeRelation> $relations */
        $relations = $this->em->getRepository(KnowledgeRelation::class)->findBy([], ['createdAt' => 'ASC']);
        if (!$private) {
            $relations = array_values(array_filter($relations, static fn (KnowledgeRelation $r): bool => $r->isActive()
                && $r->getSource()->isPublic()
                && (null === $r->getTargetNode() || $r->getTargetNode()->isPublic())));
        }

        $export = [
            'schema' => self::SCHEMA,
            'schemaVersion' => self::SCHEMA_VERSION,
            'scope' => $scope,
            'exportedAt' => ($now ?? new \DateTimeImmutable())->format(\DATE_ATOM),
        ];
        if ($private) {
            $export['confidentiality'] = self::CONFIDENTIALITY;
        }
        $export['domains'] = array_map(static fn (Domain $d): array => [
            'code' => $d->getCode(),
            'label' => $d->getLabel(),
            'status' => $d->getStatus()->value,
        ], $domains);
        $export['nodes'] = array_map(fn (KnowledgeNode $n): array => $this->node($n, $private), $nodes);
        $export['relations'] = array_map(fn (KnowledgeRelation $r): array => $this->relation($r, $private), $relations);
        $export['stats'] = ['domains' => \count($domains), 'nodes' => \count($nodes), 'relations' => \count($relations)];

        return $export;
    }

    /** @return array<string, mixed> */
    private function node(KnowledgeNode $n, bool $private): array
    {
        $data = [
            'id' => $n->getBusinessId(),
            'nodeType' => $n->getNodeType()->value,
            'title' => $n->getTitle(),
            'summary' => $n->getSummary(),
            'domain' => $n->getPrimaryDomain()?->getCode(),
            'domains' => array_values(array_map(static fn (Domain $d): string => $d->getCode(), $n->getDomains()->toArray())),
            'origin' => $n->getOrigin()->value,
            'restitution' => $n->getRestitution()->value,
            'epistemicStatus' => $n->getEpistemicStatus()->value,
            'validationStatus' => $n->getValidationStatus()->value,
            'visibility' => $n->getVisibility()->value,
            'aliases' => array_values(array_map(static fn ($a): array => [
                'id' => $a->getAlias(),
                'kind' => $a->getKind()->value,
                'decision' => $a->getDecision(),
            ], $n->getAliases()->toArray())),
        ];
        if ($private) {
            $data['investigations'] = $n->getInvestigations();
            $data['lotId'] = $n->getSourceLot();
            $data['provenanceRaw'] = $n->getProvenanceRaw();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function relation(KnowledgeRelation $r, bool $private): array
    {
        $data = [
            'id' => $r->getId()->toRfc4122(),
            'source' => $r->getSource()->getBusinessId(),
            'targetKind' => $r->getTargetKind(),
            'target' => $r->getTargetNode()?->getBusinessId() ?? $r->getTargetDomain()?->getCode(),
            'type' => $r->getType()->value,
            'direction' => $r->getDirection()->value,
            'origin' => $r->getOrigin()->value,
            'epistemicStatus' => $r->getEpistemicStatus()->value,
            'validationStatus' => $r->getValidationStatus()->value,
            'description' => $r->getDescription(),
        ];
        if ($private) {
            $data['active'] = $r->isActive();
            $data['justification'] = $r->getJustification();
            $data['suspension'] = $r->isActive() ? null : ['decision' => $r->getSuspensionDecision(), 'reason' => $r->getSuspensionReason()];
        }

        return $data;
    }
}
