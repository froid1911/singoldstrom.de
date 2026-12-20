<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Enum\PlaceKind;

/**
 * Selects the matching district/PLZ/city row from the cached Berlin WFS dataset and sums the city districts.
 */
final class BerlinConsumptionLookup
{
    /**
     * @param array<string, mixed> $cached
     *
     * @return array{householdsMwh: float, commercialMwh: float, municipalMwh: float, dataYear: int}|null
     */
    public static function find(Place $place, array $cached): ?array
    {
        if (PlaceKind::Plz === $place->kind) {
            $row = BerlinConsumptionRows::row($cached['plz'] ?? null, $place->plz);

            return null === $row ? null : self::summary([$row]);
        }
        if (PlaceKind::District === $place->kind) {
            $row = BerlinConsumptionRows::rowCaseInsensitive(
                $cached['bezirke'] ?? null,
                $place->district ?? $place->name,
            );

            return null === $row ? null : self::summary([$row]);
        }
        if (in_array($place->kind, [PlaceKind::City, PlaceKind::State], true) && 'Berlin' === $place->name) {
            $rows = BerlinConsumptionRows::rows($cached['bezirke'] ?? null);

            return [] === $rows ? null : self::summary($rows);
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{householdsMwh: float, commercialMwh: float, municipalMwh: float, dataYear: int}|null
     */
    public static function summary(array $rows): ?array
    {
        $latestYear = 0;
        foreach ($rows as $row) {
            if (!is_numeric($row['dataYear'] ?? null)) {
                continue;
            }

            $latestYear = max($latestYear, (int) $row['dataYear']);
        }
        if ($latestYear <= 0) {
            return null;
        }
        $households = 0.0;
        $commercial = 0.0;
        $municipal = 0.0;
        foreach ($rows as $row) {
            if ((int) ($row['dataYear'] ?? 0) !== $latestYear) {
                continue;
            }
            $households += (float) ($row['householdsMwh'] ?? 0.0);
            $commercial += (float) ($row['commercialMwh'] ?? 0.0);
            $municipal += (float) ($row['municipalMwh'] ?? 0.0);
        }

        return [
            'householdsMwh' => round($households, 1),
            'commercialMwh' => round($commercial, 1),
            'municipalMwh' => round($municipal, 1),
            'dataYear' => $latestYear,
        ];
    }
}
