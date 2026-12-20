<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;

/**
 * Identity part of one PlaceScope criterion (kind, state, name and name prefixes).
 */
final readonly class PlaceCriterion
{
    /**
     * @param array<array-key, mixed> $values
     */
    public function __construct(
        private array $values,
    ) {}

    public function matches(Place $place): bool
    {
        return (
            self::matchesKinds($place, $this->values['kinds'] ?? null)
            && self::matchesStates($place, $this->values['states'] ?? null)
            && self::matchesStateCodes($place, $this->values['state_codes'] ?? null)
            && self::matchesNames($place, $this->values['names'] ?? null)
            && self::matchesNamePrefixes($place, $this->values['name_prefixes'] ?? null)
        );
    }

    private static function matchesKinds(Place $place, mixed $values): bool
    {
        return null === $values || is_array($values) && in_array($place->kind->value, $values, true);
    }

    private static function matchesStates(Place $place, mixed $values): bool
    {
        return (
            null === $values
            || is_array($values)
            && null !== $place->state
            && in_array($place->state, $values, true)
        );
    }

    private static function matchesStateCodes(Place $place, mixed $values): bool
    {
        if (null === $values) {
            return true;
        }
        if (!is_array($values)) {
            return false;
        }
        $code = $place->stateCode ?? PlaceState::code($place->state);

        return null !== $code && in_array($code, $values, true);
    }

    private static function matchesNames(Place $place, mixed $values): bool
    {
        return null === $values || is_array($values) && in_array($place->name, $values, true);
    }

    private static function matchesNamePrefixes(Place $place, mixed $values): bool
    {
        return null === $values || is_array($values) && self::hasPrefix($place->name, $values);
    }

    /**
     * @param array<array-key, mixed> $prefixes
     */
    private static function hasPrefix(string $value, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (is_string($prefix) && str_starts_with($value, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
