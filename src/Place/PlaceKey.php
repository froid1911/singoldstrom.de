<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Enum\PlaceKind;

/**
 * Canonical key of a place: a five-digit postal code or a region key such as "stadt-berlin" or "de".
 */
final readonly class PlaceKey
{
    public function __construct(
        public string $value,
        public ?PlaceKind $kind = null,
    ) {}

    public static function fromPlace(Place $place): self
    {
        return new self($place->regionKey ?? $place->plz, $place->kind);
    }

    public function isPostalCode(): bool
    {
        return 1 === preg_match('/^\d{5}$/', $this->value);
    }

    public function isArea(): bool
    {
        return null !== $this->kind && $this->kind->isArea();
    }
}
