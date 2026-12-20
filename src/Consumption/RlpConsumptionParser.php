<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Parses the semicolon-separated CSV export of the Energieatlas Rheinland-Pfalz (Stromverbrauch nach Sektor).
 * Values are kWh in the export and are converted to MWh; the newest year with a positive total wins.
 */
final class RlpConsumptionParser
{
    /**
     * @return array{annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float, year: int, status: string, name: string}|null
     */
    public static function parse(string $csv, string $code): ?array
    {
        $lines = preg_split('/\R/', $csv);
        if (!is_array($lines)) {
            return null;
        }
        $columns = null;
        $latest = null;
        foreach ($lines as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }
            $cells = RlpHeader::cells($line);
            if (null === $columns) {
                $columns = RlpHeader::columns($cells);
                continue;
            }
            $parsed = RlpDataRow::parse($cells, $columns, $code);
            if (null !== $parsed && (null === $latest || $parsed['year'] > $latest['year'])) {
                $latest = $parsed;
            }
        }

        return $latest;
    }
}
