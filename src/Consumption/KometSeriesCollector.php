<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Collects the relevant KomET series (annual final energy in MWh, electricity carriers) into a raw
 * region/year/sector map. Parsing of observations and dimension lookup are delegated to KometValues.
 */
final class KometSeriesCollector
{
    private const array SECTORS = ['T', 'MUNICIPALITY', 'INDUSTRY', 'HOUSEHOLDS', 'CTS', 'TRANSPORT'];

    /**
     * @param array<array-key, mixed> $series
     *
     * @return array<string, array{name: string, years: array<string, array<string, array<string, float>>>}>
     */
    public static function collect(KometStructure $structure, array $series): array
    {
        $raw = [];
        foreach ($series as $key => $entry) {
            if (!is_string($key) || !is_array($entry)) {
                continue;
            }
            self::append($raw, $structure, explode(':', $key), $entry);
        }

        return $raw;
    }

    /**
     * @param array<string, array{name: string, years: array<string, array<string, array<string, float>>>}> $raw
     * @param list<string> $parts
     * @param array<array-key, mixed> $entry
     */
    private static function append(array &$raw, KometStructure $structure, array $parts, array $entry): void
    {
        if (
            'A' !== KometValues::id($structure, 'FREQUENCY', $parts)
            || 'ENER_FINAL' !== KometValues::id($structure, 'D_INDICATOR', $parts)
            || 'MWH' !== KometValues::id($structure, 'D_UNIT', $parts)
        ) {
            return;
        }
        $sector = KometValues::id($structure, 'D_MUNICIPAL_SECTOR', $parts);
        $energy = KometValues::id($structure, 'D_ENERGY_SOURCES', $parts);
        $regionId = KometValues::id($structure, 'D_REGIONAL_UNIT', $parts);
        if (
            null === $sector
            || !in_array($sector, self::SECTORS, true)
            || !in_array($energy, ['STROM', 'HEIZSTROM'], true)
            || null === $regionId
            || 1 !== preg_match('/^\d{5,12}$/', $regionId)
        ) {
            return;
        }
        $observations = $entry['observations'] ?? null;
        if (!is_array($observations)) {
            return;
        }
        $name = KometValues::regionName($structure, $parts) ?? $regionId;
        $raw[$regionId] ??= ['name' => $name, 'years' => []];
        $raw[$regionId]['name'] = $name;
        foreach ($observations as $timeIndex => $observation) {
            $year = $structure->time((int) $timeIndex);
            $value = is_array($observation) ? $observation[0] ?? null : null;
            if (null === $year || 1 !== preg_match('/^\d{4}$/', $year) || !is_numeric($value) || $value < 0) {
                continue;
            }
            $raw[$regionId]['years'][$year][$sector][$energy] = (float) $value;
        }
    }
}
