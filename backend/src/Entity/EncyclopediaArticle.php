<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ValidationStatus;
use App\Enum\Visibility;
use App\Repository\EncyclopediaArticleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Article encyclopédique rattaché à un nœud. Le contenu vit dans des révisions append-only :
 * modifier un article crée une nouvelle révision, le texte précédent n'est jamais écrasé.
 */
#[ORM\Entity(repositoryClass: EncyclopediaArticleRepository::class)]
#[ORM\Table(name: 'encyclopedia_article')]
#[ORM\UniqueConstraint(name: 'uniq_article_business_id', columns: ['business_id'])]
#[ORM\UniqueConstraint(name: 'uniq_article_slug_lang', columns: ['slug', 'language'])]
#[ORM\HasLifecycleCallbacks]
class EncyclopediaArticle
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 64, updatable: false)]
    #[Assert\Regex('/^[A-Z][A-Z0-9-]{1,63}$/')]
    private string $businessId;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private KnowledgeNode $node;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank]
    private string $title;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $subtitle = null;

    #[ORM\Column(length: 200)]
    #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')]
    private string $slug;

    #[ORM\Column(length: 8)]
    #[Assert\Regex('/^[a-z]{2}(-[A-Z]{2})?$/')]
    private string $language;

    #[ORM\Column(length: 32)]
    #[Assert\Choice(['definition', 'sheet', 'standard', 'dossier', 'chapter'])]
    private string $format = 'standard';

    #[ORM\Column(length: 16, enumType: ValidationStatus::class)]
    private ValidationStatus $editorialStatus = ValidationStatus::DRAFT;

    #[ORM\Column(length: 16, enumType: ValidationStatus::class)]
    private ValidationStatus $scientificStatus = ValidationStatus::DRAFT;

    #[ORM\Column(length: 8, enumType: Visibility::class)]
    private Visibility $visibility = Visibility::PRIVATE;

    #[ORM\Column]
    private int $currentRevisionNumber = 0;

    /** @var Collection<int, ArticleRevision> */
    #[ORM\OneToMany(targetEntity: ArticleRevision::class, mappedBy: 'article', cascade: ['persist'])]
    #[ORM\OrderBy(['number' => 'ASC'])]
    private Collection $revisions;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $businessId, KnowledgeNode $node, string $title, string $slug, string $language = 'fr')
    {
        $this->id = Uuid::v7();
        $this->businessId = $businessId;
        $this->node = $node;
        $this->title = $title;
        $this->slug = $slug;
        $this->language = $language;
        $this->revisions = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Ajoute une révision. Seul moyen de modifier le contenu.
     *
     * @param array<string, mixed> $content contenu structuré (sections)
     */
    public function revise(array $content, string $author, ?string $comment = null): ArticleRevision
    {
        ++$this->currentRevisionNumber;
        $revision = new ArticleRevision($this, $this->currentRevisionNumber, $this->title, $content, $author, $comment);
        $this->revisions->add($revision);
        $this->touch();

        return $revision;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getBusinessId(): string
    {
        return $this->businessId;
    }

    public function getNode(): KnowledgeNode
    {
        return $this->node;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getSubtitle(): ?string
    {
        return $this->subtitle;
    }

    public function setSubtitle(?string $subtitle): void
    {
        $this->subtitle = $subtitle;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getFormat(): string
    {
        return $this->format;
    }

    public function setFormat(string $format): void
    {
        $this->format = $format;
    }

    public function getEditorialStatus(): ValidationStatus
    {
        return $this->editorialStatus;
    }

    public function setEditorialStatus(ValidationStatus $status): void
    {
        $this->editorialStatus = $status;
    }

    public function getScientificStatus(): ValidationStatus
    {
        return $this->scientificStatus;
    }

    public function setScientificStatus(ValidationStatus $status): void
    {
        $this->scientificStatus = $status;
    }

    public function getVisibility(): Visibility
    {
        return $this->visibility;
    }

    public function setVisibility(Visibility $visibility): void
    {
        $this->visibility = $visibility;
    }

    public function isPublic(): bool
    {
        return Visibility::PUBLIC === $this->visibility;
    }

    public function getCurrentRevisionNumber(): int
    {
        return $this->currentRevisionNumber;
    }

    public function getCurrentRevision(): ?ArticleRevision
    {
        $last = $this->revisions->last();

        return false === $last ? null : $last;
    }

    /** @return Collection<int, ArticleRevision> */
    public function getRevisions(): Collection
    {
        return $this->revisions;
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
