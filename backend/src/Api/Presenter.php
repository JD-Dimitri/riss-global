<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\ArticleRevision;
use App\Entity\Domain;
use App\Entity\EncyclopediaArticle;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Entity\Methodology;

/**
 * Représentations JSON publiques. Liste blanche explicite des champs : aucune donnée
 * interne (provenance brute, lot source) n'est exposée par l'API publique.
 */
final class Presenter
{
    /** @return array<string, mixed> */
    public static function domain(Domain $d): array
    {
        return [
            'code' => $d->getCode(),
            'label' => $d->getLabel(),
            'status' => $d->getStatus()->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function nodeSummary(KnowledgeNode $n): array
    {
        return [
            'id' => $n->getBusinessId(),
            'type' => $n->getNodeType()->value,
            'title' => $n->getTitle(),
            'slug' => $n->getSlug(),
            'primaryDomain' => $n->getPrimaryDomain()?->getCode(),
            'epistemicStatus' => $n->getEpistemicStatus()->value,
            'validationStatus' => $n->getValidationStatus()->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function node(KnowledgeNode $n): array
    {
        return self::nodeSummary($n) + [
            'summary' => $n->getSummary(),
            'investigations' => $n->getInvestigations(),
            'domains' => array_values(array_map(static fn (Domain $d) => $d->getCode(), $n->getDomains()->toArray())),
            'origin' => $n->getOrigin()->value,
            'restitution' => $n->getRestitution()->value,
            'epistemicLabel' => $n->getEpistemicStatus()->label(),
            'geo' => null === $n->getLatitude() ? null : ['lat' => $n->getLatitude(), 'lon' => $n->getLongitude()],
            'dates' => [
                'phenomenon' => $n->getPhenomenonDate()?->format('Y-m-d'),
                'publication' => $n->getPublicationDate()?->format('Y-m-d'),
                'integration' => $n->getIntegratedAt()->format(\DATE_ATOM),
            ],
            'links' => [
                'self' => '/api/v1/nodes/'.rawurlencode($n->getBusinessId()),
                'neighborhood' => '/api/v1/graph/neighborhood?node='.rawurlencode($n->getBusinessId()),
                'neural' => '/neural/'.rawurlencode($n->getBusinessId()),
                'permalink' => '/n/'.rawurlencode($n->getBusinessId()),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function relation(KnowledgeRelation $r): array
    {
        return [
            'id' => $r->getId()->toRfc4122(),
            'source' => $r->getSource()->getBusinessId(),
            'target' => $r->getTargetNode()?->getBusinessId() ?? $r->getTargetDomain()?->getCode(),
            'targetKind' => $r->getTargetKind(),
            'type' => $r->getType()->value,
            'direction' => $r->getDirection()->value,
            'description' => $r->getDescription(),
            'justification' => $r->getJustification(),
            'epistemicStatus' => $r->getEpistemicStatus()->value,
            'epistemicLabel' => $r->getEpistemicStatus()->label(),
            'validationStatus' => $r->getValidationStatus()->value,
            'origin' => $r->getOrigin()->value,
            'causalClaim' => $r->getType()->isCausal(),
            'sources' => array_values(array_map(static fn ($s) => [
                'title' => $s->getTitle(),
                'type' => $s->getSourceType(),
                'authors' => $s->getAuthors(),
                'year' => $s->getYear(),
                'url' => $s->getUrl(),
            ], $r->getSources()->toArray())),
        ];
    }

    /** @return array<string, mixed> */
    public static function article(EncyclopediaArticle $a, bool $withContent = true): array
    {
        $current = $a->getCurrentRevision();
        $data = [
            'id' => $a->getBusinessId(),
            'node' => $a->getNode()->getBusinessId(),
            'title' => $a->getTitle(),
            'subtitle' => $a->getSubtitle(),
            'slug' => $a->getSlug(),
            'language' => $a->getLanguage(),
            'format' => $a->getFormat(),
            'editorialStatus' => $a->getEditorialStatus()->value,
            'scientificStatus' => $a->getScientificStatus()->value,
            'revision' => $a->getCurrentRevisionNumber(),
            'updatedAt' => $a->getUpdatedAt()->format(\DATE_ATOM),
            'links' => [
                'self' => '/api/v1/articles/'.rawurlencode($a->getBusinessId()),
                'revisions' => '/api/v1/articles/'.rawurlencode($a->getBusinessId()).'/revisions',
                'neural' => '/neural/'.rawurlencode($a->getNode()->getBusinessId()),
                'permalink' => '/a/'.rawurlencode($a->getBusinessId()),
            ],
        ];
        if ($withContent) {
            $data['content'] = $current?->getContent();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function revision(ArticleRevision $r, bool $withContent): array
    {
        $data = [
            'number' => $r->getNumber(),
            'title' => $r->getTitle(),
            'author' => $r->getAuthor(),
            'comment' => $r->getComment(),
            'createdAt' => $r->getCreatedAt()->format(\DATE_ATOM),
        ];
        if ($withContent) {
            $data['content'] = $r->getContent();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function methodology(Methodology $m): array
    {
        return [
            'code' => $m->getCode(),
            'name' => $m->getName(),
            'definition' => $m->getDefinition(),
            'limitations' => $m->getLimitations(),
            'origin' => $m->getOrigin()->value,
            'validationStatus' => $m->getValidationStatus()->value,
            'version' => $m->getVersion(),
        ];
    }
}
