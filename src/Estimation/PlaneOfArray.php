<?php

declare(strict_types=1);

namespace App\Estimation;

/**
 * One module plane in Open-Meteo convention: azimuth 0 = south, -90 = east, 90 = west, 180 = north.
 * weight: share of the unit's capacity on this plane; factor: yield factor (tracked systems > 1).
 */
final readonly class PlaneOfArray
{
    public function __construct(
        public int $azimuth,
        public int $tilt,
        public float $weight = 1.0,
        public float $factor = 1.0,
    ) {}

    public function key(): string
    {
        return sprintf('%d/%d/%s', $this->azimuth, $this->tilt, $this->factor);
    }
}
