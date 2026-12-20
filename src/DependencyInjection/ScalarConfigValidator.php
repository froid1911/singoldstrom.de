<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * Type and range checks for scalar application configuration values.
 */
final class ScalarConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        foreach (AppConfigPass::STRINGS as $key) {
            if (!is_string($parameters[$key] ?? null)) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" must be a string.', $key));
            }
        }
        if (!is_bool($parameters['app.plants.show_organisations'] ?? null)) {
            throw new InvalidArgumentException('Parameter "app.plants.show_organisations" must be a boolean.');
        }
        self::validateFloats($parameters);
        self::validateIntegers($parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateFloats(array $parameters): void
    {
        foreach (AppConfigPass::FLOATS as $key => [$min, $max]) {
            $value = $parameters[$key] ?? null;
            if (!is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" must be numeric.', $key));
            }
            $number = (float) $value;
            if (null !== $min && $number < $min || null !== $max && $number > $max) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" is outside its allowed range.', $key));
            }
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateIntegers(array $parameters): void
    {
        foreach (AppConfigPass::INTEGERS as $key => [$min, $max]) {
            $value = $parameters[$key] ?? null;
            if (!is_int($value) || null !== $min && $value < $min || null !== $max && $value > $max) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" is not a valid integer.', $key));
            }
        }
    }
}
