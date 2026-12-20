<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use InvalidArgumentException;

/**
 * Declarative applicability rule for place-scoped sources. The scope is an OR over criteria; every non-empty field
 * inside one criterion is an AND. Malformed configuration fails fast instead of silently matching every place.
 */
final readonly class PlaceScope
{
    private const array FIELDS = [
        'kinds',
        'states',
        'state_codes',
        'names',
        'name_prefixes',
        'keys',
        'key_prefixes',
        'ags',
        'plz_prefixes',
    ];

    /**
     * @param array<array-key, mixed> $criteria
     */
    public function __construct(
        private array $criteria = [],
    ) {
        foreach ($criteria as $index => $criterion) {
            if (!is_array($criterion) || [] === $criterion) {
                throw new InvalidArgumentException(sprintf(
                    'PlaceScope criterion #%s must be a non-empty array.',
                    (string) $index,
                ));
            }
            foreach ($criterion as $field => $values) {
                if (!is_string($field) || !in_array($field, self::FIELDS, true)) {
                    throw new InvalidArgumentException(sprintf('Unknown PlaceScope field "%s".', (string) $field));
                }
                if (!is_array($values) || [] === $values) {
                    throw new InvalidArgumentException(sprintf(
                        'PlaceScope field "%s" must be a non-empty list.',
                        $field,
                    ));
                }
                foreach ($values as $value) {
                    if (!is_string($value) || '' === $value) {
                        throw new InvalidArgumentException(sprintf(
                            'PlaceScope field "%s" must contain non-empty strings.',
                            $field,
                        ));
                    }
                }
            }
        }
    }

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
