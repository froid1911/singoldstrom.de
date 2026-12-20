<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Dashboard, generation, consumption and charging summary schemas.
 */
final class DashboardSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'ConsumptionQuality' => Schema::enum([
                'local',
                'configured',
                'official',
                'reported',
                'modelled',
                'estimated',
            ]),
            'LiveData' => Schema::object([
                'currentKw' => Schema::number(),
                'timestamp' => Schema::nullable(Schema::string()),
                'todayKwhSoFar' => Schema::number(),
                'todayKwhForecast' => Schema::number(),
                'yesterdayKwh' => Schema::number(),
                'peakKwToday' => Schema::number(),
                'greenCharging' => Schema::boolean(),
            ], [
                'currentKw',
                'timestamp',
                'todayKwhSoFar',
                'todayKwhForecast',
                'yesterdayKwh',
                'peakKwToday',
                'greenCharging',
            ]),
            'Consumption' => Schema::object([
                'nowKw' => Schema::nullable(Schema::number()),
                'shareNow' => Schema::nullable(Schema::number()),
                'shareToday' => Schema::nullable(Schema::number()),
                'source' => Schema::nullable(Schema::string()),
                'quality' => Schema::nullable(Schema::ref('ConsumptionQuality')),
                'qualityLabel' => Schema::nullable(Schema::string()),
                'sourceName' => Schema::nullable(Schema::string()),
                'dataYear' => Schema::nullable(Schema::integer()),
            ], ['nowKw', 'shareNow', 'shareToday']),
            'ConsumptionAssumptions' => Schema::object([
                'householdsMwh' => Schema::number(),
                'commercialMwh' => Schema::number(),
                'municipalMwh' => Schema::number(),
                'annualMwh' => Schema::number(),
                'commercialBandShare' => Schema::number(),
                'dataYear' => Schema::nullable(Schema::integer()),
                'reportRenewableShare' => Schema::nullable(Schema::number()),
                'source' => Schema::string(),
                'quality' => Schema::ref('ConsumptionQuality'),
                'qualityLabel' => Schema::string(),
                'sourceName' => Schema::string(),
                'publisher' => Schema::string(),
                'sourceUrl' => Schema::nullable(Schema::string()),
                'license' => Schema::string(),
                'method' => Schema::nullable(Schema::string()),
                'population' => Schema::nullable(Schema::number()),
                'unreportedSectors' => Schema::array(Schema::string()),
                'estimatedSectors' => Schema::array(Schema::string()),
                'fetchedAt' => Schema::nullable(Schema::string()),
                'cacheStale' => Schema::nullable(Schema::boolean()),
            ], [
                'householdsMwh',
                'commercialMwh',
                'municipalMwh',
                'annualMwh',
                'commercialBandShare',
                'dataYear',
                'reportRenewableShare',
                'source',
                'quality',
                'qualityLabel',
                'sourceName',
                'publisher',
                'sourceUrl',
                'license',
                'method',
                'population',
            ]),
            'ChargingSummary' => Schema::object([
                'stationCount' => Schema::integer(),
                'chargePointCount' => Schema::integer(),
                'fastChargePointCount' => Schema::integer(),
                'totalPowerKw' => Schema::number(),
                'addedChargePointsThisYear' => Schema::integer(),
            ], [
                'stationCount',
                'chargePointCount',
                'fastChargePointCount',
                'totalPowerKw',
                'addedChargePointsThisYear',
            ]),
            'Summary' => Schema::object([
                'pv' => Schema::object([
                    'installedKwp' => Schema::number(),
                    'unitCount' => Schema::integer(),
                    'addedKwpThisYear' => Schema::number(),
                    'addedUnitsThisYear' => Schema::integer(),
                ], ['installedKwp', 'unitCount', 'addedKwpThisYear', 'addedUnitsThisYear']),
                'storage' => Schema::object([
                    'capacityKwh' => Schema::number(),
                    'unitCount' => Schema::integer(),
                    'addedKwhThisYear' => Schema::number(),
                    'addedUnitsThisYear' => Schema::integer(),
                ], ['capacityKwh', 'unitCount', 'addedKwhThisYear', 'addedUnitsThisYear']),
                'charging' => Schema::ref('ChargingSummary'),
                'live' => Schema::ref('LiveData'),
                'consumption' => Schema::ref('Consumption'),
                'dataStatus' => Schema::object([
                    'stale' => Schema::boolean(),
                    'problems' => Schema::array(Schema::string()),
                ], ['stale', 'problems']),
                'year' => Schema::integer(),
            ], ['pv', 'storage', 'charging', 'live', 'consumption', 'dataStatus', 'year']),
            'GenerationPoint' => Schema::object([
                'time' => Schema::string(),
                'kw' => Schema::number(),
                'forecast' => Schema::boolean(),
            ], ['time', 'kw', 'forecast']),
            'Generation' => Schema::object([
                'date' => Schema::string(),
                'now' => Schema::string(),
                'points' => Schema::array(Schema::ref('GenerationPoint')),
                'previous' => Schema::array(Schema::object([
                    'time' => Schema::string(),
                    'kw' => Schema::number(),
                ], ['time', 'kw'])),
                'totals' => Schema::object([
                    'kwh' => Schema::number(),
                    'kwhSoFar' => Schema::number(),
                    'previousKwh' => Schema::number(),
                    'peakKw' => Schema::number(),
                    'peakTime' => Schema::nullable(Schema::string()),
                ], ['kwh', 'kwhSoFar', 'previousKwh', 'peakKw', 'peakTime']),
            ], ['date', 'now', 'points', 'previous', 'totals']),
        ];
    }
}
