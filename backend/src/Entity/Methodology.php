<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Origin;
use App\Enum\ValidationStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Registre des méthodologies (PUAL, RIRC, SRP, PSR, ACV…). Un instrument original n'est pas
 * présenté comme validé scientifiquement (prompt §12).
 */
#[ORM\Entity]
#[ORM\Table(name: 'methodology')]
#[ORM\UniqueConstraint(name: 'uniq_methodology_code', columns: ['code'])]
class Methodology
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 16, updatable: false)]
    #[Assert\Regex('/^[A-Z]{2,16}$/')]
    private string $code;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $definition = null;

    /** @var list<array{step: string, question: string}> */
    #[ORM\Column(type: Types::JSON)]
    private array $procedure = [];

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $limitations = null;

    #[ORM\Column(length: 16, enumType: Origin::class)]
    private Origin $origin;

    #[ORM\Column(length: 16, enumType: ValidationStatus::class)]
    private ValidationStatus $validationStatus = ValidationStatus::DRAFT;

    #[ORM\Column(length: 16)]
    private string $version = '0.1';

    public function __construct(string $code, string $name, Origin $origin)
    {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->name = $name;
        $this->origin = $origin;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDefinition(): ?string
    {
        return $this->definition;
    }

    public function setDefinition(?string $definition): void
    {
        $this->definition = $definition;
    }

    /** @return list<array{step: string, question: string}> */
    public function getProcedure(): array
    {
        return $this->procedure;
    }

    /** @param list<array{step: string, question: string}> $procedure */
    public function setProcedure(array $procedure): void
    {
        $this->procedure = $procedure;
    }

    public function getLimitations(): ?string
    {
        return $this->limitations;
    }

    public function setLimitations(?string $limitations): void
    {
        $this->limitations = $limitations;
    }

    public function getOrigin(): Origin
    {
        return $this->origin;
    }

    public function getValidationStatus(): ValidationStatus
    {
        return $this->validationStatus;
    }

    public function getVersion(): string
    {
        return $this->version;
    }
}
