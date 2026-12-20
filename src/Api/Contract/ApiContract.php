<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Single source of truth for the HTTP API contract. The OpenAPI document and the frontend TypeScript types are
 * generated from this definition; contract tests validate real responses against the same schemas.
 */
final class ApiContract
{
    /**
     * @return array<string, mixed>
     */
    public static function document(): array
    {
        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Singoldstrom API',
                'version' => '1.0.0',
                'description' => 'Öffentliche JSON-API und token-geschützte interne Cron-/Import-Endpunkte.',
            ],
            'servers' => [
                ['url' => 'http://localhost:8080', 'description' => 'Lokale Entwicklung'],
            ],
            'tags' => [
                ['name' => 'public'],
                ['name' => 'internal'],
            ],
            'paths' => self::paths(),
            'components' => [
                'schemas' => self::schemas(),
                'parameters' => self::parameters(),
                'securitySchemes' => [
                    'cronToken' => ['type' => 'apiKey', 'in' => 'query', 'name' => 'token'],
                    'importToken' => ['type' => 'http', 'scheme' => 'bearer'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function schemas(): array
    {
        return [
            ...CommonSchemas::definitions(),
            ...EnergySchemas::definitions(),
            ...MapSchemas::definitions(),
            ...HistorySchemas::definitions(),
            ...InternalSchemas::definitions(),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function parameters(): array
    {
        return [
            'PlacePlz' => [
                'name' => 'plz',
                'in' => 'query',
                'required' => false,
                'description' => 'Fünfstellige deutsche Postleitzahl.',
                'schema' => Schema::string(null, '^\d{5}$'),
            ],
            'PlaceArea' => [
                'name' => 'area',
                'in' => 'query',
                'required' => false,
                'description' => 'Gebietsschlüssel, z. B. stadt-berlin oder de.',
                'schema' => Schema::string(null, '^[a-z0-9-]{2,64}$'),
            ],
            'DateQuery' => [
                'name' => 'date',
                'in' => 'query',
                'required' => false,
                'description' => 'Lokaler Kalendertag (YYYY-MM-DD); leer = heute.',
                'schema' => Schema::string(null, '^\d{4}-\d{2}-\d{2}$'),
            ],
            'SearchQuery' => [
                'name' => 'q',
                'in' => 'query',
                'required' => false,
                'description' => 'Suchtext (mindestens 2 Zeichen).',
                'schema' => Schema::string(),
            ],
            'LatitudeQuery' => [
                'name' => 'latitude',
                'in' => 'query',
                'required' => true,
                'schema' => Schema::number(),
            ],
            'LongitudeQuery' => [
                'name' => 'longitude',
                'in' => 'query',
                'required' => true,
                'schema' => Schema::number(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function paths(): array
    {
        $place = [self::ref('PlacePlz'), self::ref('PlaceArea')];

        return [
            '/api/summary' => [
                'get' => self::operation('getSummary', 'Summary', parameters: $place),
            ],
            '/api/generation' => [
                'get' => self::operation('getGeneration', 'Generation', parameters: [
                    ...$place,
                    self::ref('DateQuery'),
                ]),
            ],
            '/api/buildout' => [
                'get' => self::operation('getBuildout', 'Buildout', parameters: $place),
            ],
            '/api/segments' => [
                'get' => self::operation('getSegments', 'Segments', parameters: $place),
            ],
            '/api/balcony' => [
                'get' => self::operation('getBalcony', 'Balcony', parameters: $place),
            ],
            '/api/charging-stations' => [
                'get' => self::operation(
                    'getChargingStations',
                    'ChargingStations',
                    parameters: [
                        ...$place,
                        ['name' => 'bbox', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                        ['name' => 'zoom', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                    ],
                    contentTypes: ['application/geo+json', 'application/json'],
                ),
            ],
            '/api/meta' => [
                'get' => self::operation('getMeta', 'Meta', parameters: $place),
            ],
            '/api/best-times' => [
                'get' => self::operation('getBestTimes', 'BestTimes', parameters: $place),
            ],
            '/api/market' => [
                'get' => self::operation('getMarket', 'Market', parameters: $place),
            ],
            '/api/municipal' => [
                'get' => self::operation('getMunicipal', 'Municipal', parameters: $place),
            ],
            '/api/scenario' => [
                'get' => self::operation('getScenario', 'Scenario', parameters: $place, errors: [503]),
            ],
            '/api/ev-share' => [
                'get' => self::operation('getEvShare', 'EvShare', parameters: $place),
            ],
            '/api/heat-pump' => [
                'get' => self::operation('getHeatPump', 'HeatPump', parameters: $place),
            ],
            '/api/records' => [
                'get' => self::operation('getRecords', 'Records', parameters: $place),
            ],
            '/api/status' => [
                'get' => self::operation('getStatus', 'StatusResponse', parameters: $place),
            ],
            '/api/plants' => [
                'get' => self::operation(
                    'getPlants',
                    'Plants',
                    parameters: $place,
                    contentTypes: ['application/geo+json', 'application/json'],
                ),
            ],
            '/api/review' => [
                'get' => self::operation('getReviewYears', 'ReviewYears', parameters: $place),
            ],
            '/api/review/{year}' => [
                'get' => self::operation('getReview', 'Review', parameters: $place, pathParameters: [
                    'year' => ['name' => 'year', 'in' => 'path', 'required' => true, 'schema' => Schema::integer()],
                ]),
            ],
            '/api/places' => [
                'get' => self::operation('getPlaces', 'PlacesResponse'),
            ],
            '/api/places/search' => [
                'get' => self::operation('searchPlaces', 'PlaceSearchResponse', parameters: [self::ref('SearchQuery')]),
            ],
            '/api/places/quick-picks' => [
                'get' => self::operation('getPlaceQuickPicks', 'QuickPicksResponse'),
            ],
            '/api/places/nearby' => [
                'get' => self::operation(
                    'getNearbyPlace',
                    'PlaceNearbyResponse',
                    parameters: [self::ref('LatitudeQuery'), self::ref('LongitudeQuery')],
                    errors: [404],
                ),
            ],
            '/api/places/{plz}/refresh' => [
                'post' => self::operation(
                    'refreshPlace',
                    'PlaceRefreshResponse',
                    pathParameters: [
                        'plz' => [
                            'name' => 'plz',
                            'in' => 'path',
                            'required' => true,
                            'schema' => Schema::string(null, '^\\d{5}$'),
                        ],
                    ],
                    errors: [400, 404, 503],
                ),
            ],
            '/api/areas/{key}/refresh' => [
                'post' => self::operation(
                    'refreshArea',
                    'PlaceRefreshResponse',
                    pathParameters: [
                        'key' => [
                            'name' => 'key',
                            'in' => 'path',
                            'required' => true,
                            'schema' => Schema::string(null, '^[a-z0-9-]{2,64}$'),
                        ],
                    ],
                    errors: [400, 404, 503],
                ),
            ],
            '/api/areas/{key}' => [
                'get' => self::operation('getArea', 'AreaDetails', pathParameters: [
                    'key' => [
                        'name' => 'key',
                        'in' => 'path',
                        'required' => true,
                        'schema' => Schema::string(null, '^[a-z0-9-]{2,64}$'),
                    ],
                ]),
            ],
            '/api/places/{plz}' => [
                'get' => self::operation('getPlace', 'PlaceDetails', pathParameters: [
                    'plz' => [
                        'name' => 'plz',
                        'in' => 'path',
                        'required' => true,
                        'schema' => Schema::string(null, '^\d{5}$'),
                    ],
                ]),
            ],
            '/api/best-times.ics' => [
                'get' => self::operation(
                    'getBestTimesCalendar',
                    null,
                    parameters: $place,
                    rawResponse: ['text/calendar' => ['schema' => Schema::string()]],
                ),
            ],
            '/api/data/{name}.csv' => [
                'get' => self::operation(
                    'downloadData',
                    null,
                    parameters: $place,
                    pathParameters: [
                        'name' => [
                            'name' => 'name',
                            'in' => 'path',
                            'required' => true,
                            'schema' => Schema::string(null, '^[a-z-]+$'),
                        ],
                    ],
                    errors: [404],
                    rawResponse: ['text/csv' => ['schema' => Schema::string()]],
                ),
            ],
            ...self::internalPaths(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function internalPaths(): array
    {
        $cron = ['security' => [['cronToken' => []]]];
        $import = ['security' => [['importToken' => []]]];
        $jsonBody = [
            'required' => true,
            'content' => ['application/json' => ['schema' => ['type' => 'object', 'additionalProperties' => true]]],
        ];
        $ndjsonBody = [
            'required' => true,
            'content' => ['application/x-ndjson' => ['schema' => Schema::string()]],
        ];

        return [
            '/api/internal/cron/irradiance' => [
                'get' => self::internalOperation('runIrradianceCron', 'InternalRunResponse', $cron, errors: [502]),
                'post' => self::internalOperation('runIrradianceCronPost', 'InternalRunResponse', $cron, errors: [502]),
            ],
            '/api/internal/cron/ev-share' => [
                'get' => self::internalOperation('runEvShareCron', 'InternalRunResponse', $cron, errors: [502]),
                'post' => self::internalOperation('runEvShareCronPost', 'InternalRunResponse', $cron, errors: [502]),
            ],
            '/api/internal/cron/consumption' => [
                'get' => self::internalOperation(
                    'runConsumptionCron',
                    'InternalConsumptionResponse',
                    $cron,
                    errors: [502],
                ),
                'post' => self::internalOperation(
                    'runConsumptionCronPost',
                    'InternalConsumptionResponse',
                    $cron,
                    errors: [502],
                ),
            ],
            '/api/internal/daily/rebuild' => [
                'post' => self::operation(
                    'rebuildDaily',
                    'InternalDailyResponse',
                    pathParameters: [],
                    parameters: [
                        ['name' => 'from', 'in' => 'query', 'required' => true, 'schema' => Schema::string()],
                        ['name' => 'to', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                        ['name' => 'plz', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                    ],
                    errors: [400],
                    security: $import,
                    responseOverrides: [400 => 'InternalDailyResponse'],
                ),
            ],
            '/api/internal/import/mastr' => [
                'post' => self::operation(
                    'importMastr',
                    'InternalRunResponse',
                    parameters: [
                        ['name' => 'plz', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                        ['name' => 'force', 'in' => 'query', 'required' => false, 'schema' => Schema::boolean()],
                    ],
                    errors: [400, 422],
                    security: $import,
                    requestBody: $jsonBody,
                    responseOverrides: [400 => 'InternalErrorResponse', 422 => 'InternalRunResponse'],
                ),
            ],
            '/api/internal/import/charging' => [
                'post' => self::operation(
                    'importCharging',
                    'InternalRunResponse',
                    parameters: [['name' => 'plz', 'in' => 'query', 'required' => false, 'schema' => Schema::string()]],
                    errors: [400, 422],
                    security: $import,
                    requestBody: $jsonBody,
                    responseOverrides: [400 => 'InternalErrorResponse', 422 => 'InternalRunResponse'],
                ),
            ],
            '/api/internal/import/mastr-germany' => [
                'post' => self::operation(
                    'importMastrGermany',
                    'InternalRunResponse',
                    parameters: [
                        ['name' => 'total', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                        ['name' => 'chunk', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                        ['name' => 'chunks', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                    ],
                    errors: [422],
                    security: $import,
                    requestBody: $ndjsonBody,
                    responseOverrides: [422 => 'InternalRunResponse'],
                ),
            ],
            '/api/internal/import/charging-germany' => [
                'post' => self::operation(
                    'importChargingGermany',
                    'InternalRunResponse',
                    errors: [422],
                    security: $import,
                    requestBody: $jsonBody,
                    responseOverrides: [422 => 'InternalRunResponse'],
                ),
            ],
            '/api/internal/migrate' => [
                'post' => self::operation(
                    'migrate',
                    'InternalMigrationResponse',
                    errors: [500],
                    security: $import,
                    responseOverrides: [500 => 'InternalMigrationResponse'],
                ),
            ],
            '/api/internal/source/{key}/sync' => [
                'post' => self::operation(
                    'syncSource',
                    'InternalRunResponse',
                    parameters: [
                        ['name' => 'plz', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                        ['name' => 'scope', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                        ['name' => 'mode', 'in' => 'query', 'required' => false, 'schema' => Schema::string()],
                        ['name' => 'force', 'in' => 'query', 'required' => false, 'schema' => Schema::boolean()],
                        ['name' => 'gzip', 'in' => 'query', 'required' => false, 'schema' => Schema::boolean()],
                        ['name' => 'chunk', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                        ['name' => 'chunks', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                        ['name' => 'total', 'in' => 'query', 'required' => false, 'schema' => Schema::integer()],
                    ],
                    pathParameters: [
                        'key' => [
                            'name' => 'key',
                            'in' => 'path',
                            'required' => true,
                            'schema' => Schema::string(null, '^[A-Za-z0-9-]{2,64}$'),
                        ],
                    ],
                    errors: [400, 422],
                    security: $import,
                    responseOverrides: [400 => 'InternalRunResponse', 422 => 'InternalRunResponse'],
                ),
            ],
            '/api/internal/places' => [
                'get' => self::operation('getInternalPlaces', 'InternalPlacesResponse', security: $import),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $parameters
     * @param array<string, array<string, mixed>> $pathParameters
     * @param list<int> $errors
     * @param list<string> $contentTypes
     * @param array<string, mixed>|null $security
     * @param array<string, mixed>|null $requestBody
     * @param array<string, array<string, mixed>>|null $rawResponse
     *
     * @return array<string, mixed>
     */
    private static function operation(
        string $operationId,
        ?string $schema,
        array $parameters = [],
        array $pathParameters = [],
        array $errors = [400, 404, 503],
        array $contentTypes = ['application/json'],
        ?array $security = null,
        ?array $requestBody = null,
        ?array $rawResponse = null,
        array $responseOverrides = [],
    ): array {
        $operation = [
            'operationId' => $operationId,
            'tags' => null === $security ? ['public'] : ['internal'],
            'responses' => [
                '200' => null !== $rawResponse
                    ? ['description' => 'OK', 'content' => $rawResponse]
                    : self::response($schema ?? 'ErrorResponse', $contentTypes),
                '401' => self::errorResponse('Nicht autorisiert'),
            ],
        ];
        if (null === $security) {
            unset($operation['responses']['401']);
        }
        foreach ($errors as $status) {
            if (isset($responseOverrides[$status]) && is_string($responseOverrides[$status])) {
                $operation['responses'][(string) $status] = self::response($responseOverrides[$status], [
                    'application/json',
                ]);
                continue;
            }
            $operation['responses'][(string) $status] = self::errorResponse(match ($status) {
                400 => 'Ungültige Anfrage',
                404 => 'Nicht gefunden',
                422 => 'Import abgelehnt',
                500 => 'Serverfehler',
                502 => 'Quelle oder Cron fehlgeschlagen',
                503 => 'Dienst nicht verfügbar',
                default => 'Fehler',
            });
        }
        if ([] !== $pathParameters) {
            foreach ($pathParameters as $parameter) {
                $parameters[] = $parameter;
            }
        }
        if ([] !== $parameters) {
            $operation['parameters'] = $parameters;
        }
        if (null !== $security) {
            $operation['security'] = $security;
        }
        if (null !== $requestBody) {
            $operation['requestBody'] = $requestBody;
        }

        return $operation;
    }

    /**
     * @param array<string, mixed> $security
     * @param list<int> $errors
     *
     * @return array<string, mixed>
     */
    private static function internalOperation(
        string $operationId,
        string $schema,
        array $security,
        array $errors = [400],
    ): array {
        return self::operation(
            $operationId,
            $schema,
            security: $security,
            errors: $errors,
            responseOverrides: in_array(502, $errors, true) ? [502 => $schema] : [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function ref(string $name): array
    {
        return ['$ref' => '#/components/parameters/' . $name];
    }

    /**
     * @param list<string> $contentTypes
     *
     * @return array<string, mixed>
     */
    private static function response(string $schema, array $contentTypes): array
    {
        $content = [];
        foreach ($contentTypes as $contentType) {
            $content[$contentType] = ['schema' => Schema::ref($schema)];
        }

        return ['description' => 'OK', 'content' => $content];
    }

    /**
     * @return array<string, mixed>
     */
    private static function errorResponse(string $description): array
    {
        return [
            'description' => $description,
            'content' => ['application/json' => ['schema' => Schema::ref('ErrorResponse')]],
        ];
    }
}
