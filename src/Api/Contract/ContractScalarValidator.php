<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Primitive JSON-type validation for the lightweight contract checker.
 */
final class ContractScalarValidator
{
    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    public static function checkString(mixed $value, array $schema, string $path): array
    {
        if (!is_string($value)) {
            return [$path . ': expected string'];
        }
        if (
            isset($schema['pattern'])
            && is_string($schema['pattern'])
            && 1 !== preg_match('/' . $schema['pattern'] . '/', $value)
        ) {
            return [$path . ': string does not match pattern'];
        }

        return [];
    }

    /**
     * @return list<string>
     */
    public static function checkNumber(mixed $value, string $path): array
    {
        return is_int($value) || is_float($value) ? [] : [$path . ': expected number'];
    }

    /**
     * @return list<string>
     */
    public static function checkInteger(mixed $value, string $path): array
    {
        return is_int($value) ? [] : [$path . ': expected integer'];
    }

    /**
     * @return list<string>
     */
    public static function checkBoolean(mixed $value, string $path): array
    {
        return is_bool($value) ? [] : [$path . ': expected boolean'];
    }
}
