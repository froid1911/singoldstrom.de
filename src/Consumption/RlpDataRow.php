<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Parses one data row of the Energieatlas RLP CSV export and converts kWh values to MWh.
 */
final class RlpDataRow
{
    /**
     * @param list<string> $cells
     * @param array{code: int, year: int, status: int, name: int, households: int, commerce: int, industry: int, municipal: int} $columns
     *
     * @return array{annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float, year: int, status: string, name: string}|null
     */
    public static function parse(array $cells, array $columns, string $code): ?array
    {
        if (count($cells) <= max($columns) || trim($cells[$columns['code']]) !== $code) {
            return null;
        }
        $year = (int) trim($cells[$columns['year']]);
        if ($year < 2000) {
            return null;
        }
        $households = self::number($cells[$columns['households']]);
        $commerce = self::number($cells[$columns['commerce']]);
        $industry = self::number($cells[$columns['industry']]);
        $municipal = self::number($cells[$columns['municipal']]);
        $total = $households + $commerce + $industry + $municipal;
        if ($total <= 0) {
            return null;
        }

        return [
            'annualMwh' => round($total / 1000.0, 1),
            'householdsMwh' => round($households / 1000.0, 1),
            'commercialMwh' => round(($commerce + $industry) / 1000.0, 1),
            'municipalMwh' => round($municipal / 1000.0, 1),
            'year' => $year,
            'status' => trim($cells[$columns['status']]),
            'name' => trim($cells[$columns['name']]),
        ];
    }

    private static function number(string $value): float
    {
        $value = trim($value);

        return is_numeric($value) ? max(0.0, (float) $value) : 0.0;
    }
}
