<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Shared DTO schemas used by several API responses.
 */
final class CommonSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'SourceEntry' => Schema::object([
                'key' => Schema::string(),
                'name' => Schema::string(),
                'publisher' => Schema::string(),
                'url' => Schema::string(),
                'license' => Schema::string(),
                'importKey' => Schema::nullable(Schema::string()),
                'inFooter' => Schema::boolean(),
                'modified' => Schema::boolean(),
                'dataStatusLabel' => Schema::nullable(Schema::string()),
                'dataStatusFormat' => Schema::enum(['date', 'datetime']),
            ], ['key', 'name', 'publisher', 'url', 'license']),
            'ImportStatus' => Schema::object([
                'lastSuccessAt' => Schema::nullable(Schema::string()),
                'lastRunAt' => Schema::nullable(Schema::string()),
                'lastStatus' => Schema::nullable(Schema::enum(['running', 'success', 'failed'])),
            ], ['lastSuccessAt', 'lastRunAt', 'lastStatus']),
            'Equivalent' => Schema::object([
                'key' => Schema::string(),
                'kwh' => Schema::number(),
                'source' => Schema::string(),
            ], ['key', 'kwh', 'source']),
            'Co2Meta' => Schema::object([
                'gramsPerKwh' => Schema::number(),
                'year' => Schema::integer(),
                'source' => Schema::string(),
                'url' => Schema::nullable(Schema::string()),
            ], ['gramsPerKwh', 'year', 'source', 'url']),
            'MapCenter' => Schema::object([
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
            ], ['latitude', 'longitude']),
            'ErrorResponse' => Schema::object([
                'error' => Schema::string(),
            ], ['error']),
            'PlaceRefreshResponse' => Schema::object([
                'status' => Schema::enum(['ok']),
            ], ['status']),
        ];
    }
}
