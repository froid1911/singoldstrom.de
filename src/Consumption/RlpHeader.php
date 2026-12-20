<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Detects the CSV header of the Energieatlas RLP export and maps the required columns.
 */
final class RlpHeader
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
     * @return array{code: int, year: int, status: int, name: int, households: int, commerce: int, industry: int, municipal: int}|null
     */
    public static function columns(array $cells): ?array
    {
        $map = [
            'code' => null,
            'year' => null,
            'status' => null,
            'name' => null,
            'households' => null,
            'commerce' => null,
            'industry' => null,
            'municipal' => null,
        ];
        foreach ($cells as $index => $cell) {
            $cell = trim(str_replace("\u{FEFF}", '', $cell));
            if ('Gemeindeschlüssel' === $cell) {
                $map['code'] = $index;
            } elseif ('Jahr' === $cell) {
                $map['year'] = $index;
            } elseif ('Status Datengrundlage' === $cell) {
                $map['status'] = $index;
            } elseif ('Name' === $cell) {
                $map['name'] = $index;
            } elseif (str_starts_with($cell, 'Haushalte')) {
                $map['households'] = $index;
            } elseif (str_starts_with($cell, 'Gewerbe')) {
                $map['commerce'] = $index;
            } elseif (str_starts_with($cell, 'Wirtschaft')) {
                $map['industry'] = $index;
            } elseif (str_starts_with($cell, 'Kommunen')) {
                $map['municipal'] = $index;
            }
        }
        if (
            null === $map['code']
            || null === $map['year']
            || null === $map['status']
            || null === $map['name']
            || null === $map['households']
            || null === $map['commerce']
            || null === $map['industry']
            || null === $map['municipal']
        ) {
            return null;
        }

        return [
            'code' => $map['code'],
            'year' => $map['year'],
            'status' => $map['status'],
            'name' => $map['name'],
            'households' => $map['households'],
            'commerce' => $map['commerce'],
            'industry' => $map['industry'],
            'municipal' => $map['municipal'],
        ];
    }
}
