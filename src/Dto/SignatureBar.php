<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Dto;

final readonly class SignatureBar
{
    /** Reserve oberhalb des Schwellwerts (10 %) */
    public const float RESERVE = 0.10;

    public const string LEVEL_RED = 'red';
    public const string LEVEL_ORANGE = 'orange';
    public const string LEVEL_YELLOW = 'yellow';
    public const string LEVEL_GREEN = 'green';
    public const string LEVEL_LIGHT_GREEN = 'light-green';

    public int $threshold;

    public function __construct(public int $value, int $threshold)
    {
        $this->threshold = max(1, $threshold);
    }

    /** Obergrenze der Skala: Schwellwert + 10 % */
    public function scaleMax(): float
    {
        return $this->threshold * (1 + self::RESERVE);
    }

    /** Breite des Balkens in Prozent der Skala (höchstens 100) */
    public function width(): float
    {
        return min(100.0, $this->value * 100 / $this->scaleMax());
    }

    public function percentOfThreshold(): float
    {
        return $this->value * 100 / $this->threshold;
    }

    public function isOverflow(): bool
    {
        return $this->value > $this->scaleMax();
    }

    public function nearlyReached(): bool
    {
        return ($this->value <= $this->threshold) && ($this->value * 10 >= $this->threshold * 9);
    }

    /** Ganzzahlvergleiche, damit an den Grenzen keine Rundungsfehler entstehen. */
    public function level(): string
    {
        return match (true) {
            $this->value >= $this->threshold => self::LEVEL_LIGHT_GREEN,
            $this->value * 10 >= $this->threshold * 9 => self::LEVEL_YELLOW,
            $this->value * 2 >= $this->threshold => self::LEVEL_ORANGE,
            default => self::LEVEL_RED,
        };
    }
}
