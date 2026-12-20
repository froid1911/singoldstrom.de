<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

/**
 * Orientation bucket of a postal code (same plane definition as OrientationBucket).
 */
final class Bucket
{
    public float $kwp = 0.0;
    public int $units = 0;

    public function __construct(
        public readonly int $azimuth,
        public readonly int $tilt,
        public readonly float $factor,
    ) {}

    public function add(float $kwp): void
    {
        $this->kwp += $kwp;
        ++$this->units;
    }
}
