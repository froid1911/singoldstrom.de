<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;

/**
 * Declarative applicability rule for place-scoped sources. The scope is an OR over criteria; every non-empty field
 * inside one criterion is an AND.
 */
final readonly class PlaceScope
{
    /**
     * @param array<array-key, mixed> $criteria
     */
    public function __construct(
        private array $criteria = [],
    ) {}

    public function matches(Place $place): bool
    {
        if ([] === $this->criteria) {
            return true;
        }
        foreach ($this->criteria as $criterion) {
            if (
                is_array($criterion)
                && new PlaceCriterion($criterion)->matches($place)
                && new PlaceKeyCriterion($criterion)->matches($place)
            ) {
                return true;
            }
        }

        return false;
    }
}
