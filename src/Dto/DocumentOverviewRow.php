<?php

namespace App\Dto;

final readonly class DocumentOverviewRow
{
    public function __construct(
        public string $title,
        public string $stateName,
        public string $typeName,
        public ?int $threshold,
        public int $confirmed,
        public int $unconfirmed,
    ) {
    }

    public function isReached(): bool
    {
        return null !== $this->threshold
            && $this->threshold > 0
            && $this->confirmed >= $this->threshold;
    }
}
