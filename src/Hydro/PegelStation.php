<?php

declare(strict_types=1);

namespace App\Hydro;

/**
 * Station metadata of PEGELONLINE filtered to discharge (Q) measurements.
 */
final readonly class PegelStation
{
    public function __construct(
        public string $uuid,
        public string $name,
        public string $river,
        public float $latitude,
        public float $longitude,
    ) {}
}
