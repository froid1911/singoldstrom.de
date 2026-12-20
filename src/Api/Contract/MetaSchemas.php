<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Meta and scenario schemas.
 */
final class MetaSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'Meta' => Schema::object([
                'co2' => Schema::nullableRef('Co2Meta'),
                'place' => Schema::ref('PlaceInfo'),
                'sources' => Schema::array(Schema::ref('SourceEntry')),
                'equivalents' => Schema::array(Schema::ref('Equivalent')),
                'imports' => Schema::object([
                    'mastr' => Schema::ref('ImportStatus'),
                    'charging' => Schema::ref('ImportStatus'),
                    'irradiance' => Schema::ref('ImportStatus'),
                    'evShare' => Schema::ref('ImportStatus'),
                ], ['mastr', 'charging', 'irradiance', 'evShare']),
                'assumptions' => Schema::object([
                    'performanceRatio' => Schema::number(),
                    'fallbackAzimuth' => Schema::integer(),
                    'fallbackTilt' => Schema::integer(),
                    'trackedTilt' => Schema::integer(),
                    'trackedFactor' => Schema::number(),
                    'greenThreshold' => Schema::number(),
                    'fallbackShare' => Schema::number(),
                    'location' => Schema::ref('MapCenter'),
                    'consumption' => Schema::nullableRef('ConsumptionAssumptions'),
                    'bestTimes' => Schema::object([
                        'weightRenewable' => Schema::number(),
                        'weightPrice' => Schema::number(),
                        'weightPv' => Schema::number(),
                        'windowHours' => Schema::integer(),
                    ], ['weightRenewable', 'weightPrice', 'weightPv', 'windowHours']),
                    'market' => Schema::object(['minPricedShare' => Schema::number()], ['minPricedShare']),
                    'scenario' => Schema::object([
                        'roundTripEfficiency' => Schema::number(),
                        'fallbackSpecificYield' => Schema::number(),
                    ], ['roundTripEfficiency', 'fallbackSpecificYield']),
                ], [
                    'performanceRatio',
                    'fallbackAzimuth',
                    'fallbackTilt',
                    'trackedTilt',
                    'trackedFactor',
                    'greenThreshold',
                    'fallbackShare',
                    'location',
                    'consumption',
                    'bestTimes',
                    'market',
                    'scenario',
                ]),
            ], ['co2', 'sources', 'equivalents', 'imports', 'assumptions']),
            'ScenarioConsumptionSource' => Schema::enum([
                'local',
                'configured',
                'official',
                'reported',
                'modelled',
                'estimated',
                'missing',
            ]),
            'ScenarioConsumptionInfo' => Schema::object([
                'source' => Schema::string(),
                'quality' => Schema::ref('ConsumptionQuality'),
                'qualityLabel' => Schema::string(),
                'sourceName' => Schema::string(),
                'sourceUrl' => Schema::nullable(Schema::string()),
                'dataYear' => Schema::nullable(Schema::integer()),
                'method' => Schema::nullable(Schema::string()),
            ], ['source', 'quality', 'qualityLabel', 'sourceName', 'sourceUrl', 'dataYear', 'method']),
            'Scenario' => Schema::object([
                'year' => Schema::integer(),
                'pvPerKwp' => Schema::array(Schema::number()),
                'consumptionKw' => Schema::array(Schema::number()),
                'consumptionMwh' => Schema::number(),
                'consumptionSource' => Schema::ref('ScenarioConsumptionSource'),
                'consumptionInfo' => Schema::nullableRef('ScenarioConsumptionInfo'),
                'current' => Schema::object([
                    'pvKwp' => Schema::number(),
                    'pvUnits' => Schema::integer(),
                    'storageKwh' => Schema::number(),
                    'storageUnits' => Schema::integer(),
                ], ['pvKwp', 'pvUnits', 'storageKwh', 'storageUnits']),
                'assumptions' => Schema::object([
                    'roundTripEfficiency' => Schema::number(),
                    'strategy' => Schema::string(),
                    'gridCharging' => Schema::boolean(),
                ], ['roundTripEfficiency', 'strategy', 'gridCharging']),
            ], [
                'year',
                'pvPerKwp',
                'consumptionKw',
                'consumptionMwh',
                'consumptionSource',
                'consumptionInfo',
                'current',
                'assumptions',
            ]),
        ];
    }
}
