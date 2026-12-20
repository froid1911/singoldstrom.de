<?php

declare(strict_types=1);

namespace App\Api\Contract;

use JsonException;

/**
 * Renders structured TypeScript types: arrays, tuples, objects, unions and literals.
 */
final class TypeScriptStructuredRenderer
{
    /**
     * @param array<string, mixed> $schema
     *
     * @throws JsonException
     */
    public static function arrayType(array $schema): string
    {
        $items = Schema::asSchema($schema['items'] ?? null);
        if (true === ($schema['x-ts-tuple'] ?? false) && is_int($schema['minItems'] ?? null)) {
            $length = max(0, $schema['minItems']);

            return '[' . implode(', ', array_fill(0, $length, TypeScriptTypeRenderer::type($items))) . ']';
        }

        return 'Array<' . TypeScriptTypeRenderer::type($items) . '>';
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @throws JsonException
     */
    public static function objectType(array $schema): string
    {
        if (isset($schema['properties']) && is_array($schema['properties'])) {
            return self::inlineObject($schema);
        }
        if (isset($schema['additionalProperties']) && is_array($schema['additionalProperties'])) {
            return (
                'Record<string, '
                . TypeScriptTypeRenderer::type(Schema::asSchema($schema['additionalProperties']))
                . '>'
            );
        }
        if (true === ($schema['additionalProperties'] ?? false)) {
            return 'Record<string, unknown>';
        }

        return 'Record<string, never>';
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @throws JsonException
     */
    private static function inlineObject(array $schema): string
    {
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        $required = is_array($schema['required'] ?? null) ? $schema['required'] : [];
        $parts = [];
        foreach ($properties as $property => $propertySchema) {
            $schemaProperty = Schema::asSchema($propertySchema);
            $optional = !in_array($property, $required, true);
            $parts[] =
                TypeScriptTypeRenderer::propertyName((string) $property)
                . ($optional ? '?' : '')
                . ': '
                . TypeScriptTypeRenderer::type($schemaProperty);
        }

        return '{ ' . implode('; ', $parts) . ' }';
    }

    /**
     * @param array<array-key, mixed> $schemas
     *
     * @throws JsonException
     */
    public static function unionTypes(array $schemas, string $separator = ' | '): string
    {
        $types = [];
        foreach ($schemas as $schema) {
            $types[] = TypeScriptTypeRenderer::type(Schema::asSchema($schema));
        }

        return implode($separator, $types);
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @throws JsonException
     */
    public static function literalUnion(array $values): string
    {
        $literals = array_map(static fn(mixed $value): string => json_encode($value, JSON_THROW_ON_ERROR), $values);

        return implode(' | ', $literals);
    }
}
