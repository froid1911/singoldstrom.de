<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * Validates the equivalents shown below the live figure.
 */
final class EquivalentConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        $equivalents = $parameters['app.equivalents'] ?? null;
        if (!is_array($equivalents)) {
            throw new InvalidArgumentException('Parameter "app.equivalents" must be a list.');
        }
        foreach ($equivalents as $row) {
            if (
                !is_array($row)
                || !is_string($row['key'] ?? null)
                || !is_numeric($row['kwh'] ?? null)
                || !is_string($row['source'] ?? null)
            ) {
                throw new InvalidArgumentException('Each equivalent needs key, numeric kwh and source.');
            }
        }
    }
}
