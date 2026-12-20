<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;

/**
 * Key part of one PlaceScope criterion (place keys, AGS and postal-code prefixes).
 */
final readonly class PlaceKeyCriterion
{
    /**
     * @param array<array-key, mixed> $values
     */
    public function __construct(
        private array $values,
    ) {}

    public function matches(Place $place): bool
    {
        $key = PlaceKey::fromPlace($place);

        return (
            self::matchesKeys($key, $this->values['keys'] ?? null)
            && self::matchesKeyPrefixes($key, $this->values['key_prefixes'] ?? null)
            && self::matchesAgs($place, $this->values['ags'] ?? null)
            && self::matchesPlzPrefixes($key, $this->values['plz_prefixes'] ?? null)
        );
    }

    private static function matchesKeys(PlaceKey $key, mixed $values): bool
    {
        return null === $values || is_array($values) && in_array($key->value, $values, true);
    }

    private static function matchesKeyPrefixes(PlaceKey $key, mixed $values): bool
    {
        return null === $values || is_array($values) && self::hasPrefix($key->value, $values);
    }

    private static function matchesAgs(Place $place, mixed $values): bool
    {
        return (
            null === $values
            || is_array($values)
            && null !== $place->municipalityKey
            && in_array($place->municipalityKey, $values, true)
        );
    }

    private static function matchesPlzPrefixes(PlaceKey $key, mixed $values): bool
    {
        return null === $values || is_array($values) && self::hasPrefix($key->value, $values);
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
