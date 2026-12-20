<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Buildout, segment, municipal and electric-vehicle share schemas.
 */
final class BuildoutSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'BuildoutYear' => Schema::object([
                'year' => Schema::integer(),
                'addedKwp' => Schema::number(),
                'cumulativeKwp' => Schema::number(),
                'addedUnits' => Schema::integer(),
                'cumulativeUnits' => Schema::integer(),
                'addedStorageKwh' => Schema::number(),
                'cumulativeStorageKwh' => Schema::number(),
                'addedChargingKw' => Schema::number(),
                'cumulativeChargingKw' => Schema::number(),
                'addedChargePoints' => Schema::integer(),
                'cumulativeChargePoints' => Schema::integer(),
            ], [
                'year',
                'addedKwp',
                'cumulativeKwp',
                'addedUnits',
                'cumulativeUnits',
                'addedStorageKwh',
                'cumulativeStorageKwh',
                'addedChargingKw',
                'cumulativeChargingKw',
                'addedChargePoints',
                'cumulativeChargePoints',
            ]),
            'LatestChanges' => Schema::object([
                'importedAt' => Schema::string(),
                'comparedTo' => Schema::string(),
                'minGroup' => Schema::integer(),
                'pv' => Schema::object([
                    'added' => Schema::integer(),
                    'addedKwp' => Schema::nullable(Schema::number()),
                    'removed' => Schema::integer(),
                    'removedKwp' => Schema::nullable(Schema::number()),
                ], ['added', 'addedKwp', 'removed', 'removedKwp']),
                'balcony' => Schema::object(['added' => Schema::integer()], ['added']),
                'storage' => Schema::object([
                    'added' => Schema::integer(),
                    'addedKwh' => Schema::nullable(Schema::number()),
                    'removed' => Schema::integer(),
                    'removedKwh' => Schema::nullable(Schema::number()),
                ], ['added', 'addedKwh', 'removed', 'removedKwh']),
            ], ['importedAt', 'comparedTo', 'minGroup', 'pv', 'balcony', 'storage']),
            'Buildout' => Schema::object([
                'years' => Schema::array(Schema::ref('BuildoutYear')),
                'latestChanges' => Schema::nullableRef('LatestChanges'),
            ], ['years', 'latestChanges']),
            'SegmentRow' => Schema::object([
                'key' => Schema::string(),
                'kwp' => Schema::number(),
                'units' => Schema::integer(),
                'share' => Schema::number(),
            ], ['key', 'kwp', 'units', 'share']),
            'Segments' => Schema::object([
                'totalKwp' => Schema::number(),
                'usage' => Schema::array(Schema::ref('SegmentRow')),
                'location' => Schema::array(Schema::ref('SegmentRow')),
            ], ['totalKwp', 'usage', 'location']),
            'MunicipalUnit' => Schema::object([
                'name' => Schema::nullable(Schema::string()),
                'kwp' => Schema::number(),
                'commissionedYear' => Schema::nullable(Schema::integer()),
                'estimatedAnnualKwh' => Schema::number(),
            ], ['name', 'kwp', 'commissionedYear', 'estimatedAnnualKwh']),
            'MunicipalGenerationUnit' => Schema::object([
                'name' => Schema::nullable(Schema::string()),
                'kw' => Schema::number(),
                'commissionedYear' => Schema::nullable(Schema::integer()),
                'fuel' => Schema::string(),
                'renewable' => Schema::boolean(),
            ], ['name', 'kw', 'commissionedYear', 'fuel', 'renewable']),
            'Municipal' => Schema::object([
                'units' => Schema::array(Schema::ref('MunicipalUnit')),
                'generationUnits' => Schema::array(Schema::ref('MunicipalGenerationUnit')),
                'totals' => Schema::object([
                    'count' => Schema::integer(),
                    'kwp' => Schema::number(),
                    'estimatedAnnualKwh' => Schema::number(),
                ], ['count', 'kwp', 'estimatedAnnualKwh']),
                'specificYieldKwhPerKwp' => Schema::number(),
                'specificYieldSource' => Schema::string(),
            ], ['units', 'generationUnits', 'totals', 'specificYieldKwhPerKwp', 'specificYieldSource']),
            'EvSharePoint' => Schema::object([
                'period' => Schema::string(),
                'share' => Schema::number(),
            ], ['period', 'share']),
            'EvShareSeries' => Schema::object([
                'ags' => Schema::string(),
                'name' => Schema::string(),
                'points' => Schema::array(Schema::ref('EvSharePoint')),
            ], ['ags', 'name', 'points']),
            'EvShare' => Schema::object([
                'series' => Schema::array(Schema::ref('EvShareSeries')),
                'fetchedAt' => Schema::nullable(Schema::string()),
                'primaryAgs' => Schema::nullable(Schema::string()),
            ], ['series', 'fetchedAt', 'primaryAgs']),
        ];
    }
}
