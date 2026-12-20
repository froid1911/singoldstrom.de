<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Parses the UBA KomET SDMX JSON response into one latest electricity consumption row per municipality/district.
 * Dimension lookup lives in KometStructure/KometValues, series collection in KometSeriesCollector.
 */
final class KometParser
{
    /**
     * @param array<array-key, mixed> $payload decoded SDMX JSON data message
     *
     * @return array<string, array{name: string, year: int, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float}>
     */
    public static function parse(array $payload): array
    {
        $structure = KometStructure::fromPayload($payload);
        if (null === $structure) {
            return [];
        }
        $data = $payload['data'] ?? [];
        $dataSets = is_array($data) ? $data['dataSets'] ?? null : null;
        $series = is_array($dataSets) && is_array($dataSets[0] ?? null) ? $dataSets[0]['series'] ?? null : null;
        if (!is_array($series)) {
            return [];
        }

        return KometLatestRows::build(KometSeriesCollector::collect($structure, $series));
    }
}
