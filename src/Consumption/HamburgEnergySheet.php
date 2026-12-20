<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Identifies cells and rows in the Hamburg energy balance worksheet.
 */
final class HamburgEnergySheet
{
    /**
     * @param array<int, array<string, string>> $rows
     */
    public static function isElectricitySheet(array $rows): bool
    {
        $hasEndEnergy = false;
        $hasStrom = false;
        foreach ($rows as $cells) {
            if (
                'Endenergieverbrauch' === trim($cells['A'] ?? '')
                || 'Endenergieverbrauch' === trim($cells['C'] ?? '')
            ) {
                $hasEndEnergy = true;
            }
            foreach ($cells as $value) {
                if ('Strom' !== trim($value)) {
                    continue;
                }

                $hasStrom = true;
            }
        }

        return $hasEndEnergy && $hasStrom;
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    public static function electricityColumn(array $rows): ?string
    {
        foreach ($rows as $cells) {
            foreach ($cells as $column => $value) {
                if ('Strom' === trim($value)) {
                    return $column;
                }
            }
        }

        return null;
    }
}
