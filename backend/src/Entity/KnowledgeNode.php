<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Origin;
use App\Enum\Restitution;
use App\Enum\ValidationStatus;
use App\Enum\Visibility;
use App\Repository\KnowledgeNodeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Nœud du graphe de connaissances. L'identifiant métier est immuable (jamais réattribué) ;
 * les changements de titre ou de slug passent par des alias.
 */
#[ORM\Entity(repositoryClass: KnowledgeNodeRepository::class)]
#[ORM\Table(name: 'knowledge_node')]
#[ORM\UniqueConstraint(name: 'uniq_node_business_id', columns: ['business_id'])]
#[ORM\UniqueConstraint(name: 'uniq_node_slug', columns: ['slug'])]
#[ORM\Index(name: 'idx_node_type', columns: ['node_type'])]
#[ORM\Index(name: 'idx_node_visibility', columns: ['visibility'])]
#[ORM\HasLifecycleCallbacks]
class KnowledgeNode
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 64, updatable: false)]
    #[Assert\Regex('/^[A-Z][A-Z0-9-]{1,63}$/')]
    private string $businessId;

    #[ORM\Column(length: 32, enumType: NodeType::class)]
    private NodeType $nodeType;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    private string $title;

    #[ORM\Column(length: 200)]
    #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')]
    private string $slug;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summary = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $investigations = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Domain $primaryDomain = null;

    /** @var Collection<int, Domain> */
    #[ORM\ManyToMany(targetEntity: Domain::class)]
    #[ORM\JoinTable(name: 'knowledge_node_domain')]
    private Collection $domains;

    #[ORM\Column(length: 16, enumType: Origin::class)]
    private Origin $origin;

    #[ORM\Column(length: 16, enumType: Restitution::class)]
    private Restitution $restitution;

    #[ORM\Column(length: 16, enumType: ValidationStatus::class)]
    private ValidationStatus $validationStatus = ValidationStatus::DRAFT;

    #[ORM\Column(length: 8, enumType: EpistemicStatus::class)]
    private EpistemicStatus $epistemicStatus;

    #[ORM\Column(length: 8, enumType: Visibility::class)]
    private Visibility $visibility = Visibility::PRIVATE;

    /** @var array<string, mixed> Provenance brute (lot, fichier, ligne, codes d'origine) */
    #[ORM\Column(type: Types::JSON)]
    private array $provenanceRaw = [];

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $sourceLot = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: -90, max: 90)]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: -180, max: 180)]
    private ?float $longitude = null;

    /** Dates distinctes pour les événements (atlas planche 08, vue TIME). */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $phenomenonDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $publicationDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $integratedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, NodeAlias> */
    #[ORM\OneToMany(targetEntity: NodeAlias::class, mappedBy: 'node', cascade: ['persist'])]
    private Collection $aliases;

    public function __construct(
        string $businessId,
        NodeType $nodeType,
        string $title,
        string $slug,
        Origin $origin,
        Restitution $restitution,
        EpistemicStatus $epistemicStatus,
    ) {
        $this->id = Uuid::v7();
        $this->businessId = $businessId;
        $this->nodeType = $nodeType;
        $this->title = $title;
        $this->slug = $slug;
        $this->origin = $origin;
        $this->restitution = $restitution;
        $this->epistemicStatus = $epistemicStatus;
        $this->domains = new ArrayCollection();
        $this->aliases = new ArrayCollection();
        $this->integratedAt = new \DateTimeImmutable();
        $this->updatedAt = $this->integratedAt;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getBusinessId(): string
    {
        return $this->businessId;
    }

    public function getNodeType(): NodeType
    {
        return $this->nodeType;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        if ('' === trim($title)) {
            throw new \DomainException('Le titre d\'un nœud ne peut pas être vide.');
        }
        $this->title = $title;
        $this->touch();
    }

    /** Renommage : l'ancien slug devient un alias pour que les liens restent stables. */
    public function rename(string $title, string $newSlug): void
    {
        if ($newSlug !== $this->slug) {
            $this->aliases->add(new NodeAlias($this, $this->slug, \App\Enum\AliasKind::FORMER_SLUG, null));
            $this->slug = $newSlug;
        }
        $this->title = $title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(?string $summary): void
    {
        $this->summary = $summary;
    }

    public function getInvestigations(): ?string
    {
        return $this->investigations;
    }

    public function setInvestigations(?string $investigations): void
    {
        $this->investigations = $investigations;
    }

    public function getPrimaryDomain(): ?Domain
    {
        return $this->primaryDomain;
    }

    public function setPrimaryDomain(?Domain $domain): void
    {
        $this->primaryDomain = $domain;
        if (null !== $domain) {
            $this->addDomain($domain);
        }
    }

    /** @return Collection<int, Domain> */
    public function getDomains(): Collection
    {
        return $this->domains;
    }

    public function addDomain(Domain $domain): void
    {
        if (!$this->domains->contains($domain)) {
            $this->domains->add($domain);
        }
    }

    public function getOrigin(): Origin
    {
        return $this->origin;
    }

    public function getRestitution(): Restitution
    {
        return $this->restitution;
    }

    public function getValidationStatus(): ValidationStatus
    {
        return $this->validationStatus;
    }

    public function setValidationStatus(ValidationStatus $status): void
    {
        $this->validationStatus = $status;
    }

    public function getEpistemicStatus(): EpistemicStatus
    {
        return $this->epistemicStatus;
    }

    public function setEpistemicStatus(EpistemicStatus $status): void
    {
        $this->epistemicStatus = $status;
    }

    public function getVisibility(): Visibility
    {
        return $this->visibility;
    }

    public function setVisibility(Visibility $visibility): void
    {
        // L6 : une reconstruction (REC) reste privée, sans lien public ni QR.
        if (Visibility::PUBLIC === $visibility && Restitution::REC === $this->restitution) {
            throw new \DomainException('Une reconstruction (REC) ne peut pas être rendue publique (L6).');
        }
        $this->visibility = $visibility;
    }

    public function isPublic(): bool
    {
        return Visibility::PUBLIC === $this->visibility;
    }

    /** @return array<string, mixed> */
    public function getProvenanceRaw(): array
    {
        return $this->provenanceRaw;
    }

    /** @param array<string, mixed> $raw */
    public function setProvenanceRaw(array $raw): void
    {
        $this->provenanceRaw = $raw;
    }

    public function getSourceLot(): ?string
    {
        return $this->sourceLot;
    }

    public function setSourceLot(?string $lot): void
    {
        $this->sourceLot = $lot;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setCoordinates(?float $latitude, ?float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getPhenomenonDate(): ?\DateTimeImmutable
    {
        return $this->phenomenonDate;
    }

    public function getPublicationDate(): ?\DateTimeImmutable
    {
        return $this->publicationDate;
    }

    public function setEventDates(?\DateTimeImmutable $phenomenon, ?\DateTimeImmutable $publication): void
    {
        $this->phenomenonDate = $phenomenon;
        $this->publicationDate = $publication;
    }

    public function getIntegratedAt(): \DateTimeImmutable
    {
        return $this->integratedAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return Collection<int, NodeAlias> */
    public function getAliases(): Collection
    {
        return $this->aliases;
    }

    public function addAlias(NodeAlias $alias): void
    {
        if (!$this->aliases->contains($alias)) {
            $this->aliases->add($alias);
        }
    }
}
