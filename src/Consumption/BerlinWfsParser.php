<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Parses the Berlin Open Data WFS total layers per district/PLZ and combines them with the detailed sector
 * shares. Totals are GWh in the source and are converted to MWh.
 */
final class BerlinWfsParser
{
    /**
     * @param mixed $totals GeoJSON features with district/PLZ totals
     * @param mixed $details GeoJSON features with the detailed sectors
     *
     * @return list<array{key: string, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float, dataYear: int}>
     */
    public static function parse(mixed $totals, mixed $details, string $keyField): array
    {
        $shares = BerlinWfsDetails::shares($details, $keyField);
        $rows = [];
        foreach (self::features($totals) as $attributes) {
            $rawKey = $attributes[$keyField] ?? null;
            if (!is_string($rawKey) && !is_int($rawKey)) {
                continue;
            }
            $key = trim((string) $rawKey);
            $latest = self::latestTotal($attributes);
            if ('' === $key || null === $latest) {
                continue;
            }
            $totalMwh = $latest['totalGwh'] * 1000.0;
            [$householdsShare, $commercialShare] = $shares[$key] ?? [0.3, 0.7];
            $rows[] = [
                'key' => $key,
                'annualMwh' => round($totalMwh, 1),
                'householdsMwh' => round($totalMwh * $householdsShare, 1),
                'commercialMwh' => round($totalMwh * $commercialShare, 1),
                'municipalMwh' => 0.0,
                'dataYear' => $latest['year'],
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private static function features(mixed $features): array
    {
        if (!is_array($features)) {
            return [];
        }
        $out = [];
        foreach ($features as $feature) {
            $attributes = is_array($feature) ? $feature['properties'] ?? null : null;
            if (is_array($attributes)) {
                $out[] = $attributes;
            }
        }

        return $out;
    }

    /**
     * @param array<array-key, mixed> $attributes
     *
     * @return array{year: int, totalGwh: float}|null
     */
    private static function latestTotal(array $attributes): ?array
    {
        $latest = null;
        foreach ($attributes as $name => $value) {
            if (!is_string($name) || 1 !== preg_match('/^j(\d{4})g$/', $name, $matches) || !is_numeric($value)) {
                continue;
            }
            $year = (int) $matches[1];
            $total = (float) $value;
            if ($total > 0 && (null === $latest || $year > $latest['year'])) {
                $latest = ['year' => $year, 'totalGwh' => $total];
            }
        }

        return $latest;
    }
}
