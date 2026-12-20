<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * Validates optional CO2 metadata and explicit consumption overrides.
 */
final class Co2OverrideConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        self::validateCo2($parameters);
        self::validateConsumptionOverrides($parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateCo2(array $parameters): void
    {
        $factor = $parameters['app.co2.factor_g_per_kwh'] ?? null;
        if (null !== $factor && (!is_int($factor) && !is_float($factor))) {
            throw new InvalidArgumentException('Parameter "app.co2.factor_g_per_kwh" must be numeric or null.');
        }
        $year = $parameters['app.co2.year'] ?? null;
        if (null !== $year && !is_int($year)) {
            throw new InvalidArgumentException('Parameter "app.co2.year" must be an integer or null.');
        }
        $url = $parameters['app.co2.url'] ?? null;
        if (null !== $url && !is_string($url)) {
            throw new InvalidArgumentException('Parameter "app.co2.url" must be a string or null.');
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateConsumptionOverrides(array $parameters): void
    {
        $consumption = $parameters['app.scenario.consumption_mwh'] ?? null;
        if (!is_array($consumption)) {
            throw new InvalidArgumentException('Parameter "app.scenario.consumption_mwh" must be a map.');
        }
        foreach ($consumption as $value) {
            if (!is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException('Parameter "app.scenario.consumption_mwh" must contain numbers.');
            }
        }
    }
}
