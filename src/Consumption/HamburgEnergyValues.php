<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Extracts total and household electricity values from the Hamburg energy balance rows.
 */
final class HamburgEnergyValues
{
    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array{year: int, annualMwh: float, householdsMwh: float, commercialMwh: float}|null
     */
    public static function extract(array $rows): ?array
    {
        $column = HamburgEnergySheet::electricityColumn($rows);
        if (null === $column) {
            return null;
        }
        $unit = strtolower(trim($rows[4][$column] ?? ''));
        if (!str_contains($unit, 'mio kwh') && !str_contains($unit, 'gwh')) {
            return null;
        }
        $year = self::year($rows);
        $total = self::value($rows, 'Endenergieverbrauch', $column);
        $households = self::value($rows, 'Haushalte', $column);
        if (null === $year || null === $total || null === $households || $total <= 0) {
            return null;
        }
        $households = max(0.0, min($households, $total));
        $commercial = max(0.0, $total - $households);

        return [
            'year' => $year,
            'annualMwh' => round($total * 1000.0, 1),
            'householdsMwh' => round($households * 1000.0, 1),
            'commercialMwh' => round($commercial * 1000.0, 1),
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    private static function year(array $rows): ?int
    {
        foreach ($rows as $cells) {
            foreach ($cells as $value) {
                if (1 === preg_match('/Hamburg\s+(\d{4})/', $value, $matches)) {
                    return (int) $matches[1];
                }
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    private static function value(array $rows, string $label, string $column): ?float
    {
        foreach ($rows as $cells) {
            if ($label !== trim($cells['A'] ?? '') && $label !== trim($cells['C'] ?? '')) {
                continue;
            }
            $value = str_replace(',', '.', trim($cells[$column] ?? ''));

            return is_numeric($value) ? max(0.0, (float) $value) : null;
        }

        return null;
    }
}
