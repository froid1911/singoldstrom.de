<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Result of a postal code lookup.
 */
final readonly class GeocodedPlace
{
    public function __construct(
        public string $name,
        public float $latitude,
        public float $longitude,
        public ?string $district = null,
        public ?string $state = null,
    ) {}
}
