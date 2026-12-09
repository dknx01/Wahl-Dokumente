<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Entity;

use App\Repository\SignatureCountHistoryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Nur anhängen, nie ändern: Der Listener schreibt diese Einträge, es gibt absichtlich keine Setter.
 */
#[ORM\Entity(repositoryClass: SignatureCountHistoryRepository::class)]
#[ORM\Index(name: 'idx_sc_history_signature_count', columns: ['signature_count_id'])]
#[ORM\Index(name: 'idx_sc_history_changed_at', columns: ['changed_at'])]
class SignatureCountHistory
{
    public const string ACTION_UPDATE = 'update';
    public const string ACTION_DELETE = 'delete';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    /** Bewusst kein Fremdschlüssel, damit die Historie auch nach dem Löschen des Datensatzes erhalten bleibt. */
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $signatureCountId;
    #[ORM\ManyToOne(inversedBy: 'history')]
    #[ORM\JoinColumn(name: 'signature_count_ref_id', nullable: true, onDelete: 'SET NULL')]
    private ?SignatureCount $signatureCount;

    #[ORM\Column(length: 10)]
    private string $action;

    /** @var array<string, mixed> kompletter Zustand VOR der Änderung */
    #[ORM\Column(type: Types::JSON)]
    private array $oldValues;

    /** @var array<string, array{old: mixed, new: mixed}> nur die geänderten Felder */
    #[ORM\Column(type: Types::JSON)]
    private array $changes;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $changedAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $changedBy;

    /** E-Mail/Identifier zum Zeitpunkt der Änderung, bleibt auch erhalten, wenn der User gelöscht wird. */
    #[ORM\Column(length: 180)]
    private string $changedByIdentifier;

    /**
     * @param array<string, mixed>                         $oldValues
     * @param array<string, array{old: mixed, new: mixed}> $changes
     */
    public function __construct(
        Uuid $signatureCountId,
        string $action,
        array $oldValues,
        array $changes,
        ?User $changedBy,
        string $changedByIdentifier,
        ?SignatureCount $signatureCount = null,
    ) {
        $this->signatureCountId = $signatureCountId;
        $this->signatureCount = $signatureCount;
        $this->action = $action;
        $this->oldValues = $oldValues;
        $this->changes = $changes;
        $this->changedBy = $changedBy;
        $this->changedByIdentifier = $changedByIdentifier;
        $this->changedAt = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getSignatureCountId(): Uuid
    {
        return $this->signatureCountId;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    /** @return array<string, mixed> */
    public function getOldValues(): array
    {
        return $this->oldValues;
    }

    /** @return array<string, array{old: mixed, new: mixed}> */
    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }

    public function getChangedBy(): ?User
    {
        return $this->changedBy;
    }

    public function getChangedByIdentifier(): string
    {
        return $this->changedByIdentifier;
    }

    /** null, wenn der Datensatz inzwischen gelöscht wurde */
    public function getSignatureCount(): ?SignatureCount
    {
        return $this->signatureCount;
    }
}
