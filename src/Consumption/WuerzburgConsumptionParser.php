<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Aggregates the Opendatasoft records of the Würzburg/Mainfranken Netze electricity dataset into one latest year.
 */
final class WuerzburgConsumptionParser
{
    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array{year: int, householdsMwh: float, commercialMwh: float, municipalMwh: float}|null
     */
    public static function parse(array $payload): ?array
    {
        $results = $payload['results'] ?? null;
        if (!is_array($results)) {
            return null;
        }
        /** @var array<int, array{households: float, commercial: float, municipal: float}> $years */
        $years = [];
        foreach ($results as $record) {
            if (!is_array($record)) {
                continue;
            }
            $parsed = WuerzburgRecordParser::parse($record);
            if (null === $parsed) {
                continue;
            }
            $year = $parsed['year'];
            $years[$year] ??= ['households' => 0.0, 'commercial' => 0.0, 'municipal' => 0.0];
            $years[$year]['households'] += $parsed['households'];
            $years[$year]['commercial'] += $parsed['commercial'];
            $years[$year]['municipal'] += $parsed['municipal'];
        }
        $years = array_filter($years, static fn(array $row): bool => array_sum($row) > 0);
        if ([] === $years) {
            return null;
        }
        $latestYear = max(array_keys($years));
        $latest = $years[$latestYear];

        return [
            'year' => $latestYear,
            'householdsMwh' => round($latest['households'], 1),
            'commercialMwh' => round($latest['commercial'], 1),
            'municipalMwh' => round($latest['municipal'], 1),
        ];
    }
}
