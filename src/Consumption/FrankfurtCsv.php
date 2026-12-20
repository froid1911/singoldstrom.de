<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * CSV cell/header helper for the Frankfurt Open Data electricity export.
 */
final class FrankfurtCsv
{
    /**
     * @return list<string>
     */
    public static function cells(string $line): array
    {
        $cells = str_getcsv($line, ';', '"', '');
        $out = [];
        foreach ($cells as $cell) {
            $out[] = is_string($cell) ? $cell : '';
        }

        return $out;
    }

    /**
     * @param list<string> $cells
     *
     * @return array{year: int, households: int, total: int, commercial: int}|null
     */
    public static function columns(array $cells): ?array
    {
        $map = ['year' => null, 'households' => null, 'total' => null, 'commercial' => null];
        foreach ($cells as $index => $cell) {
            $cell = trim(str_replace("\u{FEFF}", '', $cell));
            if ('Jahr' === $cell) {
                $map['year'] = $index;
                continue;
            }
            if ('Haushalte' === $cell) {
                $map['households'] = $index;
                continue;
            }
            if ('insgesamt' === $cell) {
                $map['total'] = $index;
                continue;
            }
            if ('Gewerbe' === $cell) {
                $map['commercial'] = $index;
            }
        }
        if (
            null === $map['year']
            || null === $map['households']
            || null === $map['total']
            || null === $map['commercial']
        ) {
            return null;
        }

        return [
            'year' => $map['year'],
            'households' => $map['households'],
            'total' => $map['total'],
            'commercial' => $map['commercial'],
        ];
    }
}
