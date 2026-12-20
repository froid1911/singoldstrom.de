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
        $allOfRef = $schema['allOf'][0]['$ref'] ?? null;
        if (is_string($allOfRef)) {
            return self::refType($allOfRef, $schemas, $dtoSchemas);
        }
        $ref = $schema['$ref'] ?? null;
        if (is_string($ref)) {
            return self::refType($ref, $schemas, $dtoSchemas);
        }
        if (is_array($schema['enum'] ?? null)) {
            return self::literalType($schema['enum'][0] ?? null);
        }
        if (array_key_exists('oneOf', $schema)) {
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
        if (array_key_exists($name, $dtoSchemas)) {
            return $name . 'Dto';
        }
        $schema = $schemas[$name] ?? null;
        if (!is_array($schema)) {
            return 'mixed';
        }
        if (is_array($schema['enum'] ?? null)) {
            return self::literalType($schema['enum'][0] ?? null);
        }
        if (array_key_exists('oneOf', $schema)) {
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
