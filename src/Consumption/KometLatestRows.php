<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Selects the newest year with positive electricity values per region.
 */
final class KometLatestRows
{
    /**
     * @param array<string, array{name: string, years: array<string, array<string, array<string, float>>>}> $raw
     *
     * @return array<string, array{name: string, year: int, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float}>
     */
    public static function build(array $raw): array
    {
        $rows = [];
        foreach ($raw as $regionId => $region) {
            $years = $region['years'];
            krsort($years, SORT_NUMERIC);
            foreach ($years as $year => $data) {
                $row = KometRowBuilder::build($region['name'], (int) $year, $data);
                if (null !== $row) {
                    $rows[$regionId] = $row;
                    break;
                }
            }
        }

        return $rows;
    }
}
