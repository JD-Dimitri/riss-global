<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\EpistemicStatus;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Enum\ValidationStatus;
use App\Repository\KnowledgeRelationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Relation typée entre un nœud et une cible : un autre nœud (targetKind « entry »)
 * ou un domaine (targetKind « domain »). Exactement une cible (contrainte SQL dans la migration).
 * Aucune confiance chiffrée : la relation porte un statut épistémique et une justification.
 */
#[ORM\Entity(repositoryClass: KnowledgeRelationRepository::class)]
#[ORM\Table(name: 'knowledge_relation')]
#[ORM\Index(name: 'idx_relation_source', columns: ['source_id'])]
#[ORM\Index(name: 'idx_relation_target_node', columns: ['target_node_id'])]
#[ORM\Index(name: 'idx_relation_target_domain', columns: ['target_domain_id'])]
#[ORM\HasLifecycleCallbacks]
class KnowledgeRelation
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private KnowledgeNode $source;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?KnowledgeNode $targetNode;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Domain $targetDomain;

    #[ORM\Column(length: 32, enumType: RelationType::class)]
    private RelationType $type;

    #[ORM\Column(length: 16, enumType: RelationDirection::class)]
    private RelationDirection $direction;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $justification = null;

    #[ORM\Column(length: 16, enumType: Origin::class)]
    private Origin $origin;

    #[ORM\Column(length: 8, enumType: EpistemicStatus::class)]
    private EpistemicStatus $epistemicStatus;

    #[ORM\Column(length: 16, enumType: ValidationStatus::class)]
    private ValidationStatus $validationStatus = ValidationStatus::DRAFT;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $suspensionDecision = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $suspensionReason = null;

    /** @var Collection<int, Source> */
    #[ORM\ManyToMany(targetEntity: Source::class)]
    #[ORM\JoinTable(name: 'knowledge_relation_source')]
    private Collection $sources;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        KnowledgeNode $source,
        ?KnowledgeNode $targetNode,
        ?Domain $targetDomain,
        RelationType $type,
        RelationDirection $direction,
        Origin $origin,
        EpistemicStatus $epistemicStatus,
    ) {
        $this->id = Uuid::v7();
        $this->source = $source;
        $this->targetNode = $targetNode;
        $this->targetDomain = $targetDomain;
        $this->type = $type;
        $this->direction = $direction;
        $this->origin = $origin;
        $this->epistemicStatus = $epistemicStatus;
        $this->sources = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public static function toNode(
        KnowledgeNode $source,
        KnowledgeNode $target,
        RelationType $type,
        RelationDirection $direction,
        Origin $origin,
        EpistemicStatus $epistemicStatus,
    ): self {
        return new self($source, $target, null, $type, $direction, $origin, $epistemicStatus);
    }

    public static function toDomain(
        KnowledgeNode $source,
        Domain $target,
        RelationType $type,
        Origin $origin,
        EpistemicStatus $epistemicStatus,
    ): self {
        return new self($source, null, $target, $type, RelationDirection::DIRECTED, $origin, $epistemicStatus);
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validateConsistency(ExecutionContextInterface $context): void
    {
        if (null !== $this->targetNode && $this->targetNode === $this->source) {
            $context->buildViolation('Une relation ne peut pas relier un nœud à lui-même.')
                ->atPath('targetNode')->addViolation();
        }
        if ($this->type->isCausal() && EpistemicStatus::FE === $this->epistemicStatus
            && (null === $this->justification || '' === trim($this->justification))) {
            $context->buildViolation('Une relation causale présentée comme fait établi exige une justification.')
                ->atPath('justification')->addViolation();
        }
        if (!$this->active && null === $this->suspensionReason) {
            $context->buildViolation('Une relation suspendue doit indiquer son motif.')
                ->atPath('suspensionReason')->addViolation();
        }
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getSource(): KnowledgeNode
    {
        return $this->source;
    }

    public function getTargetNode(): ?KnowledgeNode
    {
        return $this->targetNode;
    }

    public function getTargetDomain(): ?Domain
    {
        return $this->targetDomain;
    }

    public function getTargetKind(): string
    {
        return null !== $this->targetNode ? 'entry' : 'domain';
    }

    public function getType(): RelationType
    {
        return $this->type;
    }

    public function getDirection(): RelationDirection
    {
        return $this->direction;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getJustification(): ?string
    {
        return $this->justification;
    }

    public function setJustification(?string $justification): void
    {
        $this->justification = $justification;
    }

    public function getOrigin(): Origin
    {
        return $this->origin;
    }

    public function getEpistemicStatus(): EpistemicStatus
    {
        return $this->epistemicStatus;
    }

    public function setEpistemicStatus(EpistemicStatus $status): void
    {
        $this->epistemicStatus = $status;
    }

    public function getValidationStatus(): ValidationStatus
    {
        return $this->validationStatus;
    }

    public function setValidationStatus(ValidationStatus $status): void
    {
        $this->validationStatus = $status;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /** Suspension non destructive (ex. L7) : la relation et sa trace sont conservées. */
    public function suspend(string $decision, string $reason): void
    {
        $this->active = false;
        $this->suspensionDecision = $decision;
        $this->suspensionReason = $reason;
    }

    public function reactivate(): void
    {
        $this->active = true;
    }

    public function getSuspensionDecision(): ?string
    {
        return $this->suspensionDecision;
    }

    public function getSuspensionReason(): ?string
    {
        return $this->suspensionReason;
    }

    /** @return Collection<int, Source> */
    public function getSources(): Collection
    {
        return $this->sources;
    }

    public function addSource(Source $source): void
    {
        if (!$this->sources->contains($source)) {
            $this->sources->add($source);
        }
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
