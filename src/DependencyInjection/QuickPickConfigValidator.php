<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * Validates configurable quick-pick regions.
 */
final class QuickPickConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        $picks = $parameters['app.place.quick_picks'] ?? null;
        if (!is_array($picks)) {
            throw new InvalidArgumentException('Parameter "app.place.quick_picks" must be a list.');
        }
        foreach ($picks as $pick) {
            if (!is_array($pick) || !is_string($pick['key'] ?? null) || !is_string($pick['name'] ?? null)) {
                throw new InvalidArgumentException('Each quick pick needs string key and name.');
            }
        }
    }
}
