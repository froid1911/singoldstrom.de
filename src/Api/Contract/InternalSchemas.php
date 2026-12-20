<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * DTO schemas for token-protected internal endpoints used by cronjobs and import workflows.
 */
final class InternalSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'InternalRunResponse' => Schema::object([
                'status' => Schema::enum(['running', 'success', 'failed']),
                'rowCount' => Schema::integer(),
                'message' => Schema::nullable(Schema::string()),
            ], ['status', 'rowCount', 'message']),
            'InternalErrorResponse' => Schema::object([
                'status' => Schema::enum(['failed']),
                'message' => Schema::string(),
            ], ['status', 'message']),
            'InternalConsumptionResponse' => Schema::object([
                'status' => Schema::enum(['success', 'partial', 'failed']),
                'sources' => Schema::dict(Schema::enum(['ok', 'failed'])),
            ], ['status', 'sources']),
            'InternalDailyResponse' => Schema::object([
                'status' => Schema::enum(['success', 'failed']),
                'days' => Schema::integer(),
                'message' => Schema::string(),
            ], ['status']),
            'InternalPlace' => Schema::object([
                'plz' => Schema::string(),
                'name' => Schema::string(),
                'municipalityKey' => Schema::nullable(Schema::string()),
                'postalCodes' => Schema::array(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
            ], ['plz', 'name', 'municipalityKey', 'postalCodes', 'latitude', 'longitude']),
            'InternalPlacesResponse' => Schema::object([
                'places' => Schema::array(Schema::ref('InternalPlace')),
            ], ['places']),
            'InternalMigrationResponse' => Schema::object([
                'status' => Schema::enum(['ok', 'error']),
                'output' => Schema::string(),
                'removedCaches' => Schema::array(Schema::string()),
            ], ['status', 'output', 'removedCaches']),
        ];
    }
}
