<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Adds up STROM and HEIZSTROM for one region/year and maps the KomET sectors to households, commercial/industry
 * and municipal consumption.
 */
final class KometRowBuilder
{
    private const array SECTORS = ['HOUSEHOLDS', 'CTS', 'INDUSTRY', 'TRANSPORT', 'MUNICIPALITY', 'T'];

    /**
     * @param array<array-key, mixed> $data sector => energy => value
     *
     * @return array{name: string, year: int, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float}|null
     */
    public static function build(string $name, int $year, array $data): ?array
    {
        $sector = [];
        foreach (self::SECTORS as $key) {
            $sector[$key] = self::sumElectricity($data[$key] ?? null);
        }
        $sectorSum =
            $sector['HOUSEHOLDS']
            + $sector['CTS']
            + $sector['INDUSTRY']
            + $sector['TRANSPORT']
            + $sector['MUNICIPALITY'];
        $total = $sector['T'];
        if ($sectorSum <= 0 && $total <= 0) {
            return null;
        }
        $households = $sector['HOUSEHOLDS'];
        $commercial = $sector['CTS'] + $sector['INDUSTRY'] + $sector['TRANSPORT'];
        $municipal = $sector['MUNICIPALITY'];
        if ($sectorSum <= 0) {
            $households = $total * 0.3;
            $commercial = $total * 0.65;
            $municipal = $total * 0.05;
            $sectorSum = $total;
        }
        if ($total > 0 && $sectorSum > 0 && $sectorSum !== $total) {
            $factor = $total / $sectorSum;
            $households *= $factor;
            $commercial *= $factor;
            $municipal *= $factor;
            $sectorSum = $total;
        }

        return [
            'name' => $name,
            'year' => $year,
            'annualMwh' => round($sectorSum, 1),
            'householdsMwh' => round($households, 1),
            'commercialMwh' => round($commercial, 1),
            'municipalMwh' => round($municipal, 1),
        ];
    }

    private static function sumElectricity(mixed $values): float
    {
        if (!is_array($values)) {
            return 0.0;
        }
        $sum = 0.0;
        foreach (['STROM', 'HEIZSTROM'] as $energy) {
            if (!is_numeric($values[$energy] ?? null)) {
                continue;
            }

            $sum += (float) $values[$energy];
        }

        return $sum;
    }
}
