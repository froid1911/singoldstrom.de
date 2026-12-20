<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Parses one record of the Würzburg/Mainfranken Netze electricity dataset.
 */
final class WuerzburgRecordParser
{
    /**
     * @param array<array-key, mixed> $record
     *
     * @return array{year: int, households: float, commercial: float, municipal: float}|null
     */
    public static function parse(array $record): ?array
    {
        $year = WuerzburgFieldParser::year($record['abrechnungsjahr'] ?? null);
        $sector = is_string($record['sektor'] ?? null) ? $record['sektor'] : '';
        $energy = WuerzburgFieldParser::number($record['energiemenge'] ?? null);
        if (null === $year || '' === $sector || null === $energy) {
            return null;
        }
        $bucket = self::bucket($sector, WuerzburgFieldParser::municipal($record['kommunal'] ?? null));
        if (null === $bucket) {
            return null;
        }
        $mwh = $energy / 1000.0;

        return [
            'year' => $year,
            'households' => 'households' === $bucket ? $mwh : 0.0,
            'commercial' => 'commercial' === $bucket ? $mwh : 0.0,
            'municipal' => 'municipal' === $bucket ? $mwh : 0.0,
        ];
    }

    private static function bucket(string $sector, bool $municipal): ?string
    {
        if ($municipal) {
            return 'municipal';
        }

        return match ($sector) {
            'Haushalt', 'Heizstrom' => 'households',
            'Gewerbe', 'Industrie', 'Landwirtschaft', 'Straßenbeleuchtung' => 'commercial',
            default => null,
        };
    }
}
