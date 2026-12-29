<?php

namespace App\Services;

final class CareerMatchProfile
{
    public function __construct(
        public readonly int $userId,
        public readonly array $facts,
        private readonly ?string $cvText,
    ) {}

    // A null value means a CV was provided but no text could be read.
    public function cvText(): string
    {
        return $this->cvText ?? '';
    }

    public function cvUnreadable(): bool
    {
        return $this->cvText === null;
    }

    public function hasEvidence(): bool
    {
        return $this->facts !== [] || $this->cvText() !== '';
    }
}
