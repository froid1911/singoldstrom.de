<?php

declare(strict_types=1);

namespace App\Api\Contract;

use JsonException;

/**
 * Renders one schema node as a TypeScript type expression.
 */
final class TypeScriptTypeRenderer
{
    /**
     * @param array<string, mixed> $schema
     *
     * @throws JsonException
     */
    public static function type(array $schema): string
    {
        $nullable = true === ($schema['nullable'] ?? false);
        $type = self::baseType($schema);

        return $nullable ? $type . ' | null' : $type;
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @throws JsonException
     */
    private static function baseType(array $schema): string
    {
        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            return self::refName($schema['$ref']);
        }
        if (isset($schema['allOf']) && is_array($schema['allOf'])) {
            return TypeScriptStructuredRenderer::unionTypes($schema['allOf'], ' & ');
        }
        if (array_key_exists('const', $schema)) {
            return json_encode($schema['const'], JSON_THROW_ON_ERROR);
        }
        if (isset($schema['enum']) && is_array($schema['enum'])) {
            return TypeScriptStructuredRenderer::literalUnion($schema['enum']);
        }
        if (isset($schema['oneOf']) && is_array($schema['oneOf'])) {
            return TypeScriptStructuredRenderer::unionTypes($schema['oneOf']);
        }
        $type = $schema['type'] ?? 'unknown';
        if ('array' === $type) {
            return TypeScriptStructuredRenderer::arrayType($schema);
        }
        if ('object' === $type) {
            return TypeScriptStructuredRenderer::objectType($schema);
        }

        return match ($type) {
            'string' => 'string',
            'number', 'integer' => 'number',
            'boolean' => 'boolean',
            default => 'unknown',
        };
    }

    private static function refName(string $ref): string
    {
        return substr($ref, (int) strrpos($ref, '/') + 1);
    }

    /**
     * @throws JsonException
     */
    public static function propertyName(string $name): string
    {
        return 1 === preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', $name)
            ? $name
            : json_encode($name, JSON_THROW_ON_ERROR);
    }

    public static function comment(mixed $description, string $indent = ''): string
    {
        if (!is_string($description) || '' === trim($description)) {
            return '';
        }
        $lines = preg_split('/\R/', trim($description)) ?: [];
        if (1 === count($lines)) {
            return $indent . '/** ' . $lines[0] . ' */' . "\n";
        }

        $result = $indent . "/**\n";
        foreach ($lines as $line) {
            $result .= $indent . ' * ' . $line . "\n";
        }

        return $result . $indent . " */\n";
    }
}
