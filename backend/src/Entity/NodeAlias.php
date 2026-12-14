<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AliasKind;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Alias d'un nœud : ancien slug, identifiant historique ou collision candidate (L5).
 * Un alias n'est jamais réattribué à un autre nœud.
 */
#[ORM\Entity]
#[ORM\Table(name: 'node_alias')]
#[ORM\UniqueConstraint(name: 'uniq_alias_value_kind', columns: ['alias', 'kind'])]
class NodeAlias
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'aliases')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private KnowledgeNode $node;

    #[ORM\Column(length: 200, updatable: false)]
    private string $alias;

    #[ORM\Column(length: 32, enumType: AliasKind::class, updatable: false)]
    private AliasKind $kind;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $decision;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(KnowledgeNode $node, string $alias, AliasKind $kind, ?string $decision)
    {
        $this->id = Uuid::v7();
        $this->node = $node;
        $this->alias = $alias;
        $this->kind = $kind;
        $this->decision = $decision;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getNode(): KnowledgeNode
    {
        return $this->node;
    }

    public function getAlias(): string
    {
        return $this->alias;
    }

    public function getKind(): AliasKind
    {
        return $this->kind;
    }

    public function getDecision(): ?string
    {
        return $this->decision;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
