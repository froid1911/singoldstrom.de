<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * DTO schemas for place lookup, maps, charging stations and plants.
 */
final class MapSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'AreaLevel' => Schema::enum(['country', 'state', 'kreis', 'city', 'district']),
            'PlaceLevel' => Schema::enum(['country', 'state', 'kreis', 'city', 'district', 'plz']),
            'PlaceInfo' => Schema::object([
                'plz' => Schema::string(),
                'name' => Schema::string(),
                'displayName' => Schema::string(),
                'district' => Schema::nullable(Schema::string()),
                'state' => Schema::nullable(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
                'isDefault' => Schema::boolean(),
                'known' => Schema::boolean(),
            ], ['plz', 'name', 'displayName', 'district', 'state', 'latitude', 'longitude', 'isDefault']),
            'AreaInfo' => Schema::object([
                'kind' => Schema::const('area'),
                'key' => Schema::string(),
                'level' => Schema::ref('AreaLevel'),
                'name' => Schema::string(),
                'displayName' => Schema::string(),
                'district' => Schema::nullable(Schema::string()),
                'state' => Schema::nullable(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
                'isDefault' => Schema::const(false),
                'plzCount' => Schema::integer(),
            ], [
                'kind',
                'key',
                'level',
                'name',
                'displayName',
                'district',
                'state',
                'latitude',
                'longitude',
                'isDefault',
                'plzCount',
            ]),
            'PlacesResponse' => Schema::object([
                'places' => Schema::array(Schema::ref('PlaceInfo'), 'Standardort zuerst'),
            ], ['places']),
            'PlaceDetails' => Schema::object([
                'plz' => Schema::string(),
                'name' => Schema::string(),
                'displayName' => Schema::string(),
                'district' => Schema::nullable(Schema::string()),
                'state' => Schema::nullable(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
                'isDefault' => Schema::boolean(),
                'known' => Schema::boolean(),
                'dataAvailable' => Schema::boolean(),
                'kind' => Schema::const('plz'),
                'key' => Schema::string(),
                'level' => Schema::const('plz'),
                'aliases' => Schema::array(Schema::string(), 'Weitere Ortsnamen derselben PLZ'),
            ], [
                'plz',
                'name',
                'displayName',
                'district',
                'state',
                'latitude',
                'longitude',
                'isDefault',
                'dataAvailable',
            ]),
            'AreaDetails' => Schema::object([
                'kind' => Schema::const('area'),
                'key' => Schema::string(),
                'level' => Schema::ref('AreaLevel'),
                'name' => Schema::string(),
                'displayName' => Schema::string(),
                'district' => Schema::nullable(Schema::string()),
                'state' => Schema::nullable(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
                'isDefault' => Schema::const(false),
                'plzCount' => Schema::integer(),
                'dataAvailable' => Schema::boolean(),
            ], [
                'kind',
                'key',
                'level',
                'name',
                'displayName',
                'district',
                'state',
                'latitude',
                'longitude',
                'isDefault',
                'plzCount',
                'dataAvailable',
            ]),
            'PlzSuggestion' => Schema::object([
                'name' => Schema::string(),
                'displayName' => Schema::string(),
                'district' => Schema::nullable(Schema::string()),
                'state' => Schema::nullable(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
                'isDefault' => Schema::boolean(),
                'known' => Schema::boolean(),
                'plzCount' => Schema::integer(),
                'kind' => Schema::const('plz'),
                'plz' => Schema::string(),
                'key' => Schema::string(),
                'level' => Schema::const('plz'),
            ], ['name', 'displayName', 'district', 'state', 'latitude', 'longitude', 'isDefault', 'plz']),
            'AreaSuggestion' => Schema::object([
                'name' => Schema::string(),
                'displayName' => Schema::string(),
                'district' => Schema::nullable(Schema::string()),
                'state' => Schema::nullable(Schema::string()),
                'latitude' => Schema::number(),
                'longitude' => Schema::number(),
                'isDefault' => Schema::boolean(),
                'known' => Schema::boolean(),
                'plzCount' => Schema::integer(),
                'kind' => Schema::const('area'),
                'key' => Schema::string(),
                'level' => Schema::ref('AreaLevel'),
            ], [
                'name',
                'displayName',
                'district',
                'state',
                'latitude',
                'longitude',
                'isDefault',
                'kind',
                'key',
                'level',
            ]),
            'PlaceSuggestion' => Schema::oneOf([
                Schema::ref('PlzSuggestion'),
                Schema::ref('AreaSuggestion'),
            ]),
            'PlaceSearchResponse' => Schema::object([
                'results' => Schema::array(Schema::ref('PlaceSuggestion')),
            ], ['results']),
            'PlaceNearbyResponse' => Schema::object([
                'place' => Schema::ref('PlaceInfo'),
            ], ['place']),
            'ResolvedPlace' => Schema::oneOf([
                Schema::ref('PlaceDetails'),
                Schema::ref('AreaDetails'),
            ]),
            'QuickPick' => Schema::object([
                'key' => Schema::string(),
                'name' => Schema::string(),
            ], ['key', 'name']),
            'QuickPicksResponse' => Schema::object([
                'picks' => Schema::array(Schema::ref('QuickPick')),
            ], ['picks']),
            'ChargingType' => Schema::enum(['normal', 'fast']),
            'ChargingStationFeature' => Schema::object([
                'type' => Schema::const('Feature'),
                'id' => Schema::string(),
                'geometry' => Schema::object([
                    'type' => Schema::const('Point'),
                    'coordinates' => Schema::tuple(Schema::number(), 2),
                ], ['type', 'coordinates']),
                'properties' => Schema::object([
                    'operator' => Schema::string(),
                    'street' => Schema::string(),
                    'postalCode' => Schema::string(),
                    'city' => Schema::string(),
                    'powerKw' => Schema::number(),
                    'chargePoints' => Schema::integer(),
                    'connectors' => Schema::array(Schema::string()),
                    'type' => Schema::ref('ChargingType'),
                    'commissionedAt' => Schema::nullable(Schema::string()),
                    'clusterCount' => Schema::integer(),
                ], [
                    'operator',
                    'street',
                    'postalCode',
                    'city',
                    'powerKw',
                    'chargePoints',
                    'connectors',
                    'type',
                    'commissionedAt',
                ]),
            ], ['type', 'id', 'geometry', 'properties']),
            'ChargingStations' => Schema::object([
                'type' => Schema::const('FeatureCollection'),
                'center' => Schema::ref('MapCenter'),
                'radiusKm' => Schema::number(),
                'scope' => Schema::enum(['radius', 'area']),
                'summary' => Schema::object([
                    'stationCount' => Schema::integer(),
                    'chargePointCount' => Schema::integer(),
                    'fastChargePointCount' => Schema::integer(),
                ], ['stationCount', 'chargePointCount', 'fastChargePointCount']),
                'totalStations' => Schema::integer(),
                'truncated' => Schema::boolean(),
                'clustered' => Schema::boolean(),
                'features' => Schema::array(Schema::ref('ChargingStationFeature')),
            ], ['type', 'center', 'radiusKm', 'features']),
            'PlantKind' => Schema::enum(['pv-roof', 'pv-ground', 'hydro', 'storage']),
            'PlantFeature' => Schema::object([
                'type' => Schema::const('Feature'),
                'id' => Schema::string(),
                'geometry' => Schema::object([
                    'type' => Schema::const('Point'),
                    'coordinates' => Schema::tuple(Schema::number(), 2),
                ], ['type', 'coordinates']),
                'properties' => Schema::object([
                    'kind' => Schema::ref('PlantKind'),
                    'kw' => Schema::number(),
                    'kwh' => Schema::nullable(Schema::number()),
                    'commissioned' => Schema::nullable(Schema::string()),
                    'name' => Schema::nullable(Schema::string()),
                    'municipal' => Schema::boolean(),
                    'unitUrl' => Schema::string(),
                ], ['kind', 'kw', 'kwh', 'commissioned', 'name', 'municipal', 'unitUrl']),
            ], ['type', 'id', 'geometry', 'properties']),
            'Plants' => Schema::object([
                'type' => Schema::const('FeatureCollection'),
                'center' => Schema::ref('MapCenter'),
                'features' => Schema::array(Schema::ref('PlantFeature')),
                'aggregate' => Schema::object([
                    'pv' => Schema::object([
                        'units' => Schema::integer(),
                        'kw' => Schema::number(),
                    ], ['units', 'kw']),
                    'storage' => Schema::object([
                        'units' => Schema::integer(),
                        'kw' => Schema::number(),
                        'kwh' => Schema::number(),
                    ], ['units', 'kw', 'kwh']),
                    'hydro' => Schema::object([
                        'units' => Schema::integer(),
                        'kw' => Schema::number(),
                    ], ['units', 'kw']),
                ], ['pv', 'storage', 'hydro']),
            ], ['type', 'center', 'features', 'aggregate']),
        ];
    }
}
