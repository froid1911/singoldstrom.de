<?php

declare(strict_types=1);

namespace App\Api\Dto;

use App\Api\Contract\ApiContract;

/**
 * Resolves schema references and decides whether a component has a generated DTO class.
 */
final class DtoSchemaHelper
{
    /**
     * @param array<string, mixed> $schema
     */
    public static function reference(array $schema): ?string
    {
        if (isset($schema['allOf'][0]['$ref']) && is_string($schema['allOf'][0]['$ref'])) {
            return self::name($schema['allOf'][0]['$ref']);
        }
        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            return self::name($schema['$ref']);
        }

        return null;
    }

    public static function isDto(string $schemaName): bool
    {
        $schema = ApiContract::schemas()[$schemaName] ?? null;

        return is_array($schema) && 'object' === ($schema['type'] ?? null) && isset($schema['properties']);
    }

    private static function name(string $ref): string
    {
        return substr($ref, (int) strrpos($ref, '/') + 1);
    }
}
