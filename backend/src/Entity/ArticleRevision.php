<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Révision immuable d'un article (append-only). Aucun setter : une révision enregistrée
 * ne peut plus être modifiée. Le garde-fou ORM et le déclencheur SQL de la migration
 * refusent toute mise à jour ou suppression.
 */
#[ORM\Entity]
#[ORM\Table(name: 'article_revision')]
#[ORM\UniqueConstraint(name: 'uniq_revision_article_number', columns: ['article_id', 'number'])]
#[ORM\HasLifecycleCallbacks]
class ArticleRevision
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'revisions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private EncyclopediaArticle $article;

    #[ORM\Column]
    private int $number;

    #[ORM\Column(length: 500)]
    private string $title;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    private array $content;

    #[ORM\Column(length: 200)]
    private string $author;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @param array<string, mixed> $content */
    public function __construct(EncyclopediaArticle $article, int $number, string $title, array $content, string $author, ?string $comment)
    {
        $this->id = Uuid::v7();
        $this->article = $article;
        $this->number = $number;
        $this->title = $title;
        $this->content = $content;
        $this->author = $author;
        $this->comment = $comment;
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function preventUpdate(): void
    {
        throw new \LogicException('Une révision d\'article est immuable : créer une nouvelle révision.');
    }

    #[ORM\PreRemove]
    public function preventRemove(): void
    {
        throw new \LogicException('Une révision d\'article ne peut pas être supprimée.');
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getArticle(): EncyclopediaArticle
    {
        return $this->article;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /** @return array<string, mixed> */
    public function getContent(): array
    {
        return $this->content;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
