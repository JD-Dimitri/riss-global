<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\InboxKind;
use App\Enum\InboxTarget;
use App\Enum\Origin;
use App\Enum\Visibility;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Entrée INBOX minimale (V2.0 §29.1), accord du fondateur du 13/12/2026 : brouillon privé saisi par la rédaction.
 * Le verbatim est immuable (aucun mutateur) ; la reformulation, le tri, le TCS et l'identifiant INB définitif
 * relèvent d'étapes ultérieures. Jamais publique, jamais exportée, jamais rattachée automatiquement au corpus.
 */
#[ORM\Entity]
#[ORM\Table(name: 'inbox_item')]
#[ORM\UniqueConstraint(name: 'uniq_inbox_provisional_ref', columns: ['provisional_ref'])]
#[ORM\Index(name: 'idx_inbox_created', columns: ['created_at'])]
class InboxItem
{
    public const TRIAGE_RECEIVED = 'RECEIVED';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    /** Référence provisoire (INB-P-…) ; l'identifiant INB-nnn stable est attribué au tri (Q25). */
    #[ORM\Column(length: 32)]
    private string $provisionalRef;

    #[ORM\Column(type: Types::TEXT)]
    private string $verbatim;

    #[ORM\Column(length: 24, enumType: InboxKind::class)]
    private InboxKind $kind;

    #[ORM\Column(length: 16, enumType: InboxTarget::class)]
    private InboxTarget $target;

    /** Code de domaine ou identifiant de nœud, selon la cible ; null pour INBOX. */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $targetRef;

    #[ORM\Column(length: 16, enumType: Origin::class)]
    private Origin $origin;

    #[ORM\Column(length: 16, enumType: Visibility::class)]
    private Visibility $visibility = Visibility::PRIVATE;

    #[ORM\Column(length: 16)]
    private string $triageStatus = self::TRIAGE_RECEIVED;

    #[ORM\Column(length: 120)]
    private string $createdBy;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $verbatim, InboxKind $kind, InboxTarget $target, ?string $targetRef, Origin $origin, string $createdBy)
    {
        if (Origin::IA === $origin) {
            throw new \InvalidArgumentException('Le verbatim INBOX est humain : la reformulation IA est distincte (§29.1).');
        }
        if ((InboxTarget::INBOX === $target) !== (null === $targetRef)) {
            throw new \InvalidArgumentException('Référence cible incohérente avec la cible.');
        }
        $this->id = Uuid::v7();
        $this->provisionalRef = 'INB-P-'.strtoupper(substr(str_replace('-', '', $this->id->toRfc4122()), -10));
        $this->verbatim = $verbatim;
        $this->kind = $kind;
        $this->target = $target;
        $this->targetRef = $targetRef;
        $this->origin = $origin;
        $this->createdBy = $createdBy;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProvisionalRef(): string
    {
        return $this->provisionalRef;
    }

    public function getVerbatim(): string
    {
        return $this->verbatim;
    }

    public function getKind(): InboxKind
    {
        return $this->kind;
    }

    public function getTarget(): InboxTarget
    {
        return $this->target;
    }

    public function getTargetRef(): ?string
    {
        return $this->targetRef;
    }

    public function getOrigin(): Origin
    {
        return $this->origin;
    }

    public function getVisibility(): Visibility
    {
        return $this->visibility;
    }

    public function getTriageStatus(): string
    {
        return $this->triageStatus;
    }

    public function getCreatedBy(): string
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
