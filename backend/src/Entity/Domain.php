<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DomainStatus;
use App\Repository\DomainRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Domaine historique du corpus (A–AN validés, AO–AZ proposés).
 */
#[ORM\Entity(repositoryClass: DomainRepository::class)]
#[ORM\Table(name: 'domain')]
#[ORM\UniqueConstraint(name: 'uniq_domain_code', columns: ['code'])]
class Domain
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 4)]
    #[Assert\Regex('/^[A-Z]{1,2}$/')]
    private string $code;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $label;

    #[ORM\Column(length: 16, enumType: DomainStatus::class)]
    private DomainStatus $status;

    #[ORM\Column]
    private int $sortOrder;

    public function __construct(string $code, string $label, DomainStatus $status, int $sortOrder)
    {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->label = $label;
        $this->status = $status;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function rename(string $label): void
    {
        $this->label = $label;
    }

    public function getStatus(): DomainStatus
    {
        return $this->status;
    }

    public function setStatus(DomainStatus $status): void
    {
        $this->status = $status;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
