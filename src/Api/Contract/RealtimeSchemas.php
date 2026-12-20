<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Contract schemas for the live grid, city mix, hydropower and compact "now" answers.
 */
final class RealtimeSchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        $nullableNumberList = Schema::array(Schema::nullable(Schema::number()));
        $pricePoint = Schema::object([
            'date' => Schema::string(),
            'hour' => Schema::integer(),
            'price' => Schema::number(),
        ], ['date', 'hour', 'price']);

        return [
            'CityMixFuel' => Schema::object([
                'key' => Schema::string(),
                'label' => Schema::string(),
                'units' => Schema::integer(),
            ], ['key', 'label', 'units']),
            'CityMixGroup' => Schema::object([
                'key' => Schema::string(),
                'label' => Schema::string(),
                'renewable' => Schema::boolean(),
                'units' => Schema::integer(),
                'kw' => Schema::nullable(Schema::number()),
                'share' => Schema::nullable(Schema::number()),
                'fuels' => Schema::array(Schema::ref('CityMixFuel')),
            ], ['key', 'label', 'renewable', 'units', 'kw', 'share']),
            'CityMix' => Schema::object([
                'totalKw' => Schema::number(),
                'renewableKw' => Schema::number(),
                'renewableShare' => Schema::nullable(Schema::number()),
                'groups' => Schema::array(Schema::ref('CityMixGroup')),
                'solarNowKw' => Schema::nullable(Schema::number()),
                'hydroNowKw' => Schema::nullable(Schema::number()),
                'solarNowShareOfCapacity' => Schema::nullable(Schema::number()),
                'minGroup' => Schema::integer(),
                'asOf' => Schema::nullable(Schema::string()),
            ], [
                'totalKw',
                'renewableKw',
                'renewableShare',
                'groups',
                'solarNowKw',
                'hydroNowKw',
                'solarNowShareOfCapacity',
                'minGroup',
                'asOf',
            ]),
            'GridPriceDay' => Schema::object([
                'date' => Schema::string(),
                'kind' => Schema::enum(['tomorrow', 'today', 'past']),
                'weekday' => Schema::integer(),
                'average' => Schema::nullable(Schema::number()),
                'min' => Schema::nullable(Schema::number()),
                'max' => Schema::nullable(Schema::number()),
                'slots' => $nullableNumberList,
                'hours' => $nullableNumberList,
                'sunSlots' => Schema::array(Schema::integer()),
                'sunHours' => Schema::array(Schema::integer()),
            ], [
                'date',
                'kind',
                'weekday',
                'average',
                'min',
                'max',
                'slots',
                'hours',
                'sunSlots',
                'sunHours',
            ]),
            'GridPrices' => Schema::object([
                'unit' => Schema::string(),
                'from' => Schema::string(),
                'to' => Schema::string(),
                'min' => Schema::nullable(Schema::number()),
                'max' => Schema::nullable(Schema::number()),
                'steps' => Schema::array(Schema::number()),
                'summary' => Schema::object([
                    'average' => Schema::nullable(Schema::number()),
                    'cheapestHour' => Schema::nullableRef('GridPricePoint'),
                    'dearestHour' => Schema::nullableRef('GridPricePoint'),
                    'negativeHours' => Schema::number(),
                ], ['average', 'cheapestHour', 'dearestHour', 'negativeHours']),
                'typicalDay' => Schema::object([
                    'slots' => $nullableNumberList,
                    'today' => $nullableNumberList,
                ], ['slots', 'today']),
                'sun' => Schema::object(['threshold' => Schema::number()], ['threshold']),
                'days' => Schema::array(Schema::ref('GridPriceDay')),
                'attribution' => Schema::string(),
            ], ['unit', 'from', 'to', 'min', 'max', 'steps', 'summary', 'typicalDay', 'sun', 'days', 'attribution']),
            'GridPricePoint' => $pricePoint,
            'GridMixGroup' => Schema::object([
                'key' => Schema::string(),
                'label' => Schema::string(),
                'mw' => Schema::number(),
                'share' => Schema::number(),
            ], ['key', 'label', 'mw', 'share']),
            'GridMix' => Schema::object([
                'timestamp' => Schema::nullable(Schema::string()),
                'totalMw' => Schema::nullable(Schema::number()),
                'renewableShare' => Schema::nullable(Schema::number()),
                'groups' => Schema::array(Schema::ref('GridMixGroup')),
                'attribution' => Schema::string(),
            ], ['timestamp', 'totalMw', 'renewableShare', 'groups', 'attribution']),
            'GridFrequency' => Schema::object([
                'timestamp' => Schema::string(),
                'hz' => Schema::number(),
                'deviationMhz' => Schema::integer(),
                'minHz' => Schema::number(),
                'maxHz' => Schema::number(),
                'ageSeconds' => Schema::integer(),
                'scale' => Schema::object([
                    'minHz' => Schema::number(),
                    'maxHz' => Schema::number(),
                    'normalMhz' => Schema::integer(),
                    'fullReserveMhz' => Schema::integer(),
                ], ['minHz', 'maxHz', 'normalMhz', 'fullReserveMhz']),
                'attribution' => Schema::string(),
            ], ['timestamp', 'hz', 'deviationMhz', 'minHz', 'maxHz', 'ageSeconds', 'scale', 'attribution']),
            'HydroGauge' => Schema::object([
                'key' => Schema::string(),
                'name' => Schema::string(),
                'river' => Schema::string(),
                'source' => Schema::enum(['hnd', 'pegelonline', 'glofas']),
                'flowM3s' => Schema::nullable(Schema::number()),
                'asOf' => Schema::nullable(Schema::string()),
            ], ['key', 'name', 'river', 'source', 'flowM3s', 'asOf']),
            'HydroGaugeAssumption' => Schema::object([
                'key' => Schema::string(),
                'name' => Schema::string(),
                'river' => Schema::string(),
                'designFlowM3s' => Schema::nullable(Schema::number()),
            ], ['key', 'name', 'river', 'designFlowM3s']),
            'HydroPoint' => Schema::object([
                'time' => Schema::string(),
                'kw' => Schema::number(),
            ], ['time', 'kw']),
            'Hydro' => Schema::object([
                'calibrated' => Schema::boolean(),
                'nowKw' => Schema::nullable(Schema::number()),
                'shareOfCapacity' => Schema::nullable(Schema::number()),
                'consumptionShare' => Schema::nullable(Schema::number()),
                'asOf' => Schema::nullable(Schema::string()),
                'capacityKw' => Schema::number(),
                'units' => Schema::integer(),
                'gauges' => Schema::array(Schema::ref('HydroGauge')),
                'day' => Schema::object([
                    'date' => Schema::string(),
                    'points' => Schema::array(Schema::ref('HydroPoint')),
                    'kwhSoFar' => Schema::number(),
                ], ['date', 'points', 'kwhSoFar']),
                'assumptions' => Schema::object([
                    'fullLoadHours' => Schema::integer(),
                    'source' => Schema::string(),
                    'calibrationYears' => Schema::integer(),
                    'maxAgeMinutes' => Schema::integer(),
                    'gauges' => Schema::array(Schema::ref('HydroGaugeAssumption')),
                ], ['fullLoadHours', 'source', 'calibrationYears', 'maxAgeMinutes', 'gauges']),
            ], [
                'calibrated',
                'nowKw',
                'shareOfCapacity',
                'consumptionShare',
                'asOf',
                'capacityKw',
                'units',
                'gauges',
                'day',
                'assumptions',
            ]),
            'WindPoint' => Schema::object([
                'time' => Schema::string(),
                'kw' => Schema::number(),
            ], ['time', 'kw']),
            'WindAssumptions' => Schema::object([
                'curve' => Schema::object([
                    'turbineKw' => Schema::number(),
                    'hubHeightM' => Schema::number(),
                    'maxTurbines' => Schema::integer(),
                    'shearExponent' => Schema::number(),
                    'cutInMs' => Schema::number(),
                    'ratedMs' => Schema::number(),
                    'cutOutMs' => Schema::number(),
                    'lossFactor' => Schema::number(),
                ], [
                    'turbineKw',
                    'hubHeightM',
                    'maxTurbines',
                    'shearExponent',
                    'cutInMs',
                    'ratedMs',
                    'cutOutMs',
                    'lossFactor',
                ]),
                'dataHeightM' => Schema::integer(),
                'maxAgeMinutes' => Schema::integer(),
                'source' => Schema::string(),
                'license' => Schema::string(),
            ], ['curve', 'dataHeightM', 'maxAgeMinutes', 'source', 'license']),
            'Wind' => Schema::object([
                'capacityKw' => Schema::number(),
                'units' => Schema::integer(),
                'nowKw' => Schema::nullable(Schema::number()),
                'shareOfCapacity' => Schema::nullable(Schema::number()),
                'consumptionShare' => Schema::nullable(Schema::number()),
                'asOf' => Schema::nullable(Schema::string()),
                'day' => Schema::object([
                    'date' => Schema::string(),
                    'points' => Schema::array(Schema::ref('WindPoint')),
                    'kwhSoFar' => Schema::number(),
                ], ['date', 'points', 'kwhSoFar']),
                'assumptions' => Schema::ref('WindAssumptions'),
            ], [
                'capacityKw',
                'units',
                'nowKw',
                'shareOfCapacity',
                'consumptionShare',
                'asOf',
                'day',
                'assumptions',
            ]),
            'Now' => Schema::object([
                'timestamp' => Schema::string(),
                'pvKw' => Schema::nullable(Schema::number()),
                'todayKwh' => Schema::nullable(Schema::number()),
                'todayForecastKwh' => Schema::nullable(Schema::number()),
                'installedKwp' => Schema::nullable(Schema::number()),
                'selfSufficiencyNow' => Schema::nullable(Schema::number()),
                'selfSufficiencyToday' => Schema::nullable(Schema::number()),
                'priceCtKwh' => Schema::nullable(Schema::number()),
                'trafficLight' => Schema::nullable(Schema::enum(['congestion', 'red', 'yellow', 'green'])),
                'attribution' => Schema::string(),
            ], [
                'timestamp',
                'pvKw',
                'todayKwh',
                'todayForecastKwh',
                'installedKwp',
                'selfSufficiencyNow',
                'selfSufficiencyToday',
                'priceCtKwh',
                'trafficLight',
                'attribution',
            ]),
            'OpenApiDocument' => [
                'type' => 'object',
                'additionalProperties' => true,
            ],
        ];
    }
}
