<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * DTO schemas for best times, market values, records, status, balcony, review and heat pump.
 */
final class HistorySchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'TrafficLightValue' => Schema::enum(['green', 'yellow', 'red', 'congestion']),
            'TrafficLightQuarter' => Schema::object([
                'start' => Schema::string(),
                'light' => Schema::ref('TrafficLightValue'),
            ], ['start', 'light']),
            'BestTimeHour' => Schema::object([
                'start' => Schema::string(),
                'score' => Schema::nullable(Schema::number()),
                'renewableShare' => Schema::nullable(Schema::number()),
                'priceEurMwh' => Schema::nullable(Schema::number()),
                'pvKw' => Schema::number(),
                'trafficLight' => Schema::nullableRef('TrafficLightValue'),
            ], ['start', 'score', 'renewableShare', 'priceEurMwh', 'pvKw', 'trafficLight']),
            'BestTimeDay' => Schema::object([
                'date' => Schema::string(),
                'pending' => Schema::boolean(),
                'withoutGridForecast' => Schema::boolean(),
                'window' => Schema::nullable(Schema::object([
                    'from' => Schema::string(),
                    'to' => Schema::string(),
                    'start' => Schema::string(),
                    'end' => Schema::string(),
                ], ['from', 'to', 'start', 'end'])),
                'trafficLight' => Schema::array(Schema::ref('TrafficLightQuarter')),
                'hours' => Schema::array(Schema::ref('BestTimeHour')),
            ], ['date', 'pending', 'withoutGridForecast', 'window', 'trafficLight', 'hours']),
            'BestTimes' => Schema::object([
                'days' => Schema::array(Schema::ref('BestTimeDay')),
                'updatedAt' => Schema::nullable(Schema::string()),
                'attribution' => Schema::string(),
            ], ['days', 'updatedAt', 'attribution']),
            'MarketDay' => Schema::object([
                'date' => Schema::string(),
                'complete' => Schema::boolean(),
                'energyKwh' => Schema::number(),
                'valueEur' => Schema::number(),
                'negativeHours' => Schema::number(),
                'negativeEnergyKwh' => Schema::number(),
                'pricedShare' => Schema::number(),
            ], ['date', 'complete', 'energyKwh', 'valueEur', 'negativeHours', 'negativeEnergyKwh', 'pricedShare']),
            'MarketMonth' => Schema::object([
                'month' => Schema::string(),
                'energyKwh' => Schema::number(),
                'valueEur' => Schema::number(),
                'negativeHours' => Schema::number(),
                'negativeEnergyKwh' => Schema::number(),
                'days' => Schema::integer(),
            ], ['month', 'energyKwh', 'valueEur', 'negativeHours', 'negativeEnergyKwh', 'days']),
            'Market' => Schema::object([
                'today' => Schema::nullableRef('MarketDay'),
                'days' => Schema::array(Schema::ref('MarketDay')),
                'months' => Schema::array(Schema::ref('MarketMonth')),
                'updatedAt' => Schema::nullable(Schema::string()),
                'attribution' => Schema::string(),
            ], ['today', 'days', 'months', 'updatedAt', 'attribution']),
            'RecordDay' => Schema::object([
                'day' => Schema::string(),
                'energyKwh' => Schema::number(),
                'corrected' => Schema::boolean(),
            ], ['day', 'energyKwh', 'corrected']),
            'Records' => Schema::object([
                'bestDay' => Schema::nullableRef('RecordDay'),
                'peak' => Schema::nullable(Schema::object([
                    'day' => Schema::string(),
                    'kw' => Schema::number(),
                    'at' => Schema::string(),
                ], ['day', 'kw', 'at'])),
                'longestGreen' => Schema::nullable(Schema::object([
                    'day' => Schema::string(),
                    'minutes' => Schema::integer(),
                    'from' => Schema::string(),
                    'to' => Schema::string(),
                ], ['day', 'minutes', 'from', 'to'])),
                'months' => Schema::array(Schema::object([
                    'month' => Schema::string(),
                    'bestDay' => Schema::string(),
                    'energyKwh' => Schema::number(),
                ], ['month', 'bestDay', 'energyKwh'])),
                'years' => Schema::array(Schema::object([
                    'year' => Schema::integer(),
                    'energyKwh' => Schema::number(),
                    'bestDay' => Schema::string(),
                ], ['year', 'energyKwh', 'bestDay'])),
                'milestones' => Schema::array(Schema::object([
                    'mwh' => Schema::integer(),
                    'firstDay' => Schema::nullable(Schema::string()),
                ], ['mwh', 'firstDay'])),
                'today' => Schema::object([
                    'day' => Schema::string(),
                    'provisional' => Schema::const(true),
                    'records' => Schema::array(Schema::enum(['bestDay', 'peak', 'longestGreen'])),
                ], ['day', 'provisional', 'records']),
                'co2' => Schema::nullable(Schema::object(['yearTonnes' => Schema::number()], ['yearTonnes'])),
            ], ['bestDay', 'peak', 'longestGreen', 'months', 'years', 'milestones', 'today', 'co2']),
            'StatusLevel' => Schema::enum(['green', 'yellow', 'red', 'unknown']),
            'SourceState' => Schema::object([
                'key' => Schema::string(),
                'label' => Schema::string(),
                'level' => Schema::ref('StatusLevel'),
                'lastSuccessAt' => Schema::nullable(Schema::string()),
                'lastRunAt' => Schema::nullable(Schema::string()),
                'lastRunOk' => Schema::nullable(Schema::boolean()),
                'dataUntil' => Schema::nullable(Schema::string()),
                'note' => Schema::nullable(Schema::string()),
            ], ['key', 'label', 'level', 'lastSuccessAt', 'lastRunAt', 'lastRunOk', 'dataUntil']),
            'StatusResponse' => Schema::object([
                'sources' => Schema::array(Schema::ref('SourceState')),
                'checkedAt' => Schema::string(),
            ], ['sources', 'checkedAt']),
            'Balcony' => Schema::object([
                'units' => Schema::integer(),
                'kwp' => Schema::nullable(Schema::number()),
                'shareOfUnits' => Schema::number(),
                'addedThisYear' => Schema::integer(),
                'minGroup' => Schema::integer(),
                'byYear' => Schema::array(Schema::object([
                    'year' => Schema::integer(),
                    'added' => Schema::integer(),
                    'addedKwp' => Schema::nullable(Schema::number()),
                ], ['year', 'added', 'addedKwp'])),
            ], ['units', 'kwp', 'shareOfUnits', 'addedThisYear', 'minGroup', 'byYear']),
            'ReviewYears' => Schema::object([
                'years' => Schema::array(Schema::integer()),
            ], ['years']),
            'ReviewMonth' => Schema::object([
                'month' => Schema::string(),
                'energyMwh' => Schema::number(),
            ], ['month', 'energyMwh']),
            'Review' => Schema::object([
                'year' => Schema::integer(),
                'energyMwh' => Schema::number(),
                'previousYear' => Schema::nullable(Schema::object([
                    'year' => Schema::integer(),
                    'energyMwh' => Schema::number(),
                ], ['year', 'energyMwh'])),
                'months' => Schema::array(Schema::ref('ReviewMonth')),
                'bestMonth' => Schema::ref('ReviewMonth'),
                'worstMonth' => Schema::ref('ReviewMonth'),
                'buildout' => Schema::object([
                    'addedKwp' => Schema::number(),
                    'addedUnits' => Schema::integer(),
                    'addedStorageKwh' => Schema::number(),
                    'addedChargePoints' => Schema::integer(),
                    'balcony' => Schema::object([
                        'added' => Schema::integer(),
                        'addedKwp' => Schema::nullable(Schema::number()),
                    ], ['added', 'addedKwp']),
                ], ['addedKwp', 'addedUnits', 'addedStorageKwh', 'addedChargePoints', 'balcony']),
                'hydro' => Schema::nullable(Schema::object([
                    'units' => Schema::integer(),
                    'capacityKw' => Schema::number(),
                    'annualMwh' => Schema::number(),
                    'fullLoadHours' => Schema::integer(),
                ], ['units', 'capacityKw', 'annualMwh', 'fullLoadHours'])),
                'co2' => Schema::nullable(Schema::object([
                    'tonnes' => Schema::number(),
                    'hydroTonnes' => Schema::nullable(Schema::number()),
                    'factorYear' => Schema::integer(),
                ], ['tonnes', 'hydroTonnes', 'factorYear'])),
                'evShare' => Schema::nullable(Schema::object([
                    'from' => Schema::ref('ReviewSharePoint'),
                    'to' => Schema::ref('ReviewSharePoint'),
                ], ['from', 'to'])),
                'source' => Schema::string(),
            ], [
                'year',
                'energyMwh',
                'previousYear',
                'months',
                'bestMonth',
                'worstMonth',
                'buildout',
                'hydro',
                'co2',
                'evShare',
                'source',
            ]),
            'ReviewSharePoint' => Schema::object([
                'period' => Schema::string(),
                'sharePercent' => Schema::number(),
            ], ['period', 'sharePercent']),
            'HeatPumpDay' => Schema::object([
                'date' => Schema::string(),
                'meanC' => Schema::number(),
                'minC' => Schema::number(),
                'maxC' => Schema::number(),
                'copFloor' => Schema::nullable(Schema::number()),
                'copRadiator' => Schema::nullable(Schema::number()),
                'degreeDays' => Schema::number(),
            ], ['date', 'meanC', 'minC', 'maxC', 'copFloor', 'copRadiator', 'degreeDays']),
            'HeatPump' => Schema::object([
                'today' => Schema::nullableRef('HeatPumpDay'),
                'tomorrow' => Schema::nullableRef('HeatPumpDay'),
                'monthToDate' => Schema::nullable(Schema::object([
                    'from' => Schema::string(),
                    'to' => Schema::string(),
                    'degreeDays' => Schema::number(),
                    'previousYear' => Schema::nullable(Schema::number()),
                    'changePercent' => Schema::nullable(Schema::number()),
                ], ['from', 'to', 'degreeDays', 'previousYear', 'changePercent'])),
                'assumptions' => Schema::object([
                    'carnotEfficiency' => Schema::number(),
                    'flowTempFloor' => Schema::number(),
                    'flowTempRadiator' => Schema::number(),
                    'maxCop' => Schema::number(),
                    'indoorTemp' => Schema::number(),
                    'heatingLimit' => Schema::number(),
                ], [
                    'carnotEfficiency',
                    'flowTempFloor',
                    'flowTempRadiator',
                    'maxCop',
                    'indoorTemp',
                    'heatingLimit',
                ]),
            ], ['today', 'tomorrow', 'monthToDate', 'assumptions']),
        ];
    }
}
