<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Maps contract schemas to PHP property types for generated DTOs.
 */
final class PhpDtoTypeResolver
{
    /**
     * @param array<string, mixed> $schema
     * @param array<string, array<string, mixed>> $schemas
     * @param array<string, true> $dtoSchemas
     */
    public static function propertyType(array $schema, array $schemas, array $dtoSchemas): string
    {
        if (isset($schema['allOf'][0]['$ref']) && is_string($schema['allOf'][0]['$ref'])) {
            return self::refType($schema['allOf'][0]['$ref'], $schemas, $dtoSchemas);
        }
        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            return self::refType($schema['$ref'], $schemas, $dtoSchemas);
        }
        if (isset($schema['enum']) && is_array($schema['enum'])) {
            return self::literalType($schema['enum'][0] ?? null);
        }
        if (isset($schema['oneOf'])) {
            return 'mixed';
        }

        return match ($schema['type'] ?? 'mixed') {
            'string' => 'string',
            'number' => 'float',
            'integer' => 'int',
            'boolean' => 'bool',
            'array', 'object' => 'array',
            default => 'mixed',
        };
    }

    /**
     * @param array<string, array<string, mixed>> $schemas
     * @param array<string, true> $dtoSchemas
     */
    private static function refType(string $ref, array $schemas, array $dtoSchemas): string
    {
        $name = substr($ref, (int) strrpos($ref, '/') + 1);
        if (isset($dtoSchemas[$name])) {
            return $name . 'Dto';
        }
        $schema = $schemas[$name] ?? null;
        if (!is_array($schema)) {
            return 'mixed';
        }
        if (isset($schema['enum']) && is_array($schema['enum'])) {
            return self::literalType($schema['enum'][0] ?? null);
        }
        if (isset($schema['oneOf'])) {
            return 'mixed';
        }

        return match ($schema['type'] ?? 'mixed') {
            'string' => 'string',
            'number' => 'float',
            'integer' => 'int',
            'boolean' => 'bool',
            'array', 'object' => 'array',
            default => 'mixed',
        };
    }

    private static function literalType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_float($value) => 'float',
            is_string($value) => 'string',
            default => 'mixed',
        };
    }
}
