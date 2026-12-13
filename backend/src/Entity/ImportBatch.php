<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Trace d'un import (dry-run ou appliqué). Le contentHash du fichier converti rend l'import
 * idempotent : un même contenu appliqué deux fois est détecté.
 */
#[ORM\Entity]
#[ORM\Table(name: 'import_batch')]
#[ORM\Index(name: 'idx_import_content_hash', columns: ['content_hash'])]
class ImportBatch
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 32)]
    private string $schemaVersion;

    #[ORM\Column(length: 64)]
    private string $contentHash;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $lotIds;

    #[ORM\Column(length: 16)]
    private string $mode;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    private array $report;

    #[ORM\Column(length: 200)]
    private string $actor;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param list<string>         $lotIds
     * @param array<string, mixed> $report
     */
    public function __construct(string $schemaVersion, string $contentHash, array $lotIds, string $mode, array $report, string $actor)
    {
        if (!\in_array($mode, ['DRY_RUN', 'APPLIED'], true)) {
            throw new \InvalidArgumentException('Mode d\'import inconnu.');
        }
        $this->id = Uuid::v7();
        $this->schemaVersion = $schemaVersion;
        $this->contentHash = $contentHash;
        $this->lotIds = $lotIds;
        $this->mode = $mode;
        $this->report = $report;
        $this->actor = $actor;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getSchemaVersion(): string
    {
        return $this->schemaVersion;
    }

    public function getContentHash(): string
    {
        return $this->contentHash;
    }

    /** @return list<string> */
    public function getLotIds(): array
    {
        return $this->lotIds;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    /** @return array<string, mixed> */
    public function getReport(): array
    {
        return $this->report;
    }

    public function getActor(): string
    {
        return $this->actor;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
