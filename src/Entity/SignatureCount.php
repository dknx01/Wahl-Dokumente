<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Entity;

use App\Repository\SignatureCountRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SignatureCountRepository::class)]
#[ORM\Index(name: 'idx_signature_count_recorded_at', columns: ['recorded_at'])]
#[ORM\Index(name: 'idx_signature_count_confirmed', columns: ['confirmed'])]
class SignatureCount
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(inversedBy: 'signatureCounts')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Document $document = null;

    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true])]
    #[Assert\PositiveOrZero]
    private int $amount = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $recordedAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $recordedBy = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $comment = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $confirmed = false;

    /** @var Collection<int, SignatureCountHistory> */
    #[ORM\OneToMany(targetEntity: SignatureCountHistory::class, mappedBy: 'signatureCount', fetch: 'EXTRA_LAZY')]
    #[ORM\OrderBy(['changedAt' => \SortDirection::Descending])]
    private Collection $history;

    public function __construct()
    {
        $this->recordedAt = new \DateTimeImmutable();
        $this->history = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getDocument(): ?Document
    {
        return $this->document;
    }

    public function setDocument(?Document $document): static
    {
        $this->document = $document;

        return $this;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getRecordedAt(): \DateTimeImmutable
    {
        return $this->recordedAt;
    }

    public function setRecordedAt(\DateTimeImmutable $recordedAt): static
    {
        $this->recordedAt = $recordedAt;

        return $this;
    }

    public function getRecordedBy(): ?User
    {
        return $this->recordedBy;
    }

    public function setRecordedBy(?User $recordedBy): static
    {
        $this->recordedBy = $recordedBy;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed;
    }

    public function setConfirmed(bool $confirmed): static
    {
        $this->confirmed = $confirmed;

        return $this;
    }

    /**
     * @return Collection<int, SignatureCountHistory> neueste Änderung zuerst
     */
    public function getHistory(): Collection
    {
        return $this->history;
    }

    public function setId(?Uuid $id): void
    {
        $this->id = $id;
    }
}
