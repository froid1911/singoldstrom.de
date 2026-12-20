<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use App\Place\PlaceScope;
use InvalidArgumentException;

/**
 * Domain-specific configuration checks for scopes and optional structured values.
 */
final class SpecialConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        self::validateWeights($parameters);
        self::validateScopes($parameters);
        QuickPickConfigValidator::validate($parameters);
        SourceConfigValidator::validate($parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateWeights(array $parameters): void
    {
        $sum =
            (float) ($parameters['app.best_times.weight_renewable'] ?? 0)
            + (float) ($parameters['app.best_times.weight_price'] ?? 0)
            + (float) ($parameters['app.best_times.weight_pv'] ?? 0);
        if ($sum <= 0.0) {
            throw new InvalidArgumentException('At least one app.best_times weight must be greater than zero.');
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateScopes(array $parameters): void
    {
        foreach ($parameters as $key => $value) {
            if (!str_starts_with($key, 'app.consumption.scopes.')) {
                continue;
            }
            if (!is_array($value)) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" must be a scope list.', $key));
            }
            new PlaceScope($value);
        }
    }
}
