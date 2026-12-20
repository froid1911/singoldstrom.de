<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * List-shaped application configuration checks.
 */
final class ListConfigValidator
{
    /** @var list<string> */
    private const array STRING_LISTS = [
        'app.city.postal_codes',
        'app.holidays.assumption_places',
        'app.plants.always_shown_kinds',
        'app.plants.excluded_operator_names',
        'app.mastr.municipal_operators',
    ];

    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        foreach (self::STRING_LISTS as $key) {
            self::validateStringList($parameters, $key);
        }
        self::validateMilestones($parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateStringList(array $parameters, string $key): void
    {
        $value = $parameters[$key] ?? null;
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('Parameter "%s" must be a list.', $key));
        }
        foreach ($value as $item) {
            if (!is_string($item)) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" must contain only strings.', $key));
            }
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateMilestones(array $parameters): void
    {
        $milestones = $parameters['app.records.milestones_mwh'] ?? null;
        if (!is_array($milestones) || [] !== array_filter($milestones, static fn(mixed $v): bool => !is_int($v))) {
            throw new InvalidArgumentException('Parameter "app.records.milestones_mwh" must contain integers.');
        }
    }
}
