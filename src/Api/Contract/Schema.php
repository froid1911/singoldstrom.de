<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Small OpenAPI 3.0 schema builder used by the API contract definitions and generators.
 */
final class Schema
{
    /**
     * @param array<string, array<string, mixed>> $properties
     * @param list<string> $required
     *
     * @return array<string, mixed>
     */
    public static function object(array $properties, array $required = [], ?string $description = null): array
    {
        $schema = [
            'type' => 'object',
            'properties' => $properties,
            'additionalProperties' => false,
        ];
        if ([] !== $required) {
            $schema['required'] = $required;
        }
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public static function nullable(array $schema): array
    {
        $schema['nullable'] = true;
        /** @var array<string, mixed> $schema */

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public static function asSchema(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public static function ref(string $name): array
    {
        return ['$ref' => '#/components/schemas/' . $name];
    }

    /**
     * @return array<string, mixed>
     */
    public static function nullableRef(string $name): array
    {
        return ['allOf' => [self::ref($name)], 'nullable' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public static function string(?string $description = null, ?string $pattern = null, ?string $format = null): array
    {
        $schema = ['type' => 'string'];
        if (null !== $description) {
            $schema['description'] = $description;
        }
        if (null !== $pattern) {
            $schema['pattern'] = $pattern;
        }
        if (null !== $format) {
            $schema['format'] = $format;
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public static function number(?string $description = null): array
    {
        return null === $description ? ['type' => 'number'] : ['type' => 'number', 'description' => $description];
    }

    /**
     * @return array<string, mixed>
     */
    public static function integer(?string $description = null): array
    {
        return null === $description ? ['type' => 'integer'] : ['type' => 'integer', 'description' => $description];
    }

    /**
     * @return array<string, mixed>
     */
    public static function boolean(?string $description = null): array
    {
        return null === $description ? ['type' => 'boolean'] : ['type' => 'boolean', 'description' => $description];
    }

    /**
     * @param list<string> $values
     *
     * @return array<string, mixed>
     */
    public static function enum(array $values, ?string $description = null): array
    {
        $schema = ['type' => 'string', 'enum' => $values];
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public static function const(mixed $value, ?string $description = null): array
    {
        $schema = [
            'type' => match (true) {
                is_bool($value) => 'boolean',
                is_int($value) => 'integer',
                is_float($value) => 'number',
                default => 'string',
            },
            'enum' => [$value],
        ];
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $items
     *
     * @return array<string, mixed>
     */
    public static function array(array $items, ?string $description = null): array
    {
        $schema = ['type' => 'array', 'items' => $items];
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $items
     *
     * @return array<string, mixed>
     */
    public static function tuple(array $items, int $length, ?string $description = null): array
    {
        $schema = [
            'type' => 'array',
            'items' => $items,
            'minItems' => $length,
            'maxItems' => $length,
            'x-ts-tuple' => true,
        ];
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    public static function dict(array $values, ?string $description = null): array
    {
        $schema = ['type' => 'object', 'additionalProperties' => $values];
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }

    /**
     * @param list<array<string, mixed>> $schemas
     *
     * @return array<string, mixed>
     */
    public static function oneOf(array $schemas, ?string $description = null): array
    {
        $schema = ['oneOf' => $schemas];
        if (null !== $description) {
            $schema['description'] = $description;
        }

        return $schema;
    }
}
