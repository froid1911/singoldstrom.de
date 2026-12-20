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
        $allOfRef = $schema['allOf'][0]['$ref'] ?? null;
        if (is_string($allOfRef)) {
            return self::name($allOfRef);
        }
        $ref = $schema['$ref'] ?? null;
        if (is_string($ref)) {
            return self::name($ref);
        }

        return null;
    }

    public static function isDto(string $schemaName): bool
    {
        $schema = ApiContract::schemas()[$schemaName] ?? null;

        return is_array($schema) && 'object' === ($schema['type'] ?? null) && is_array($schema['properties'] ?? null);
    }

    private static function name(string $ref): string
    {
        return substr($ref, (int) strrpos($ref, '/') + 1);
    }
}
