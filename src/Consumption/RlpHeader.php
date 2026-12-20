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
        $exact = [
            'Gemeindeschlüssel' => 'code',
            'Jahr' => 'year',
            'Status Datengrundlage' => 'status',
            'Name' => 'name',
        ];
        $prefixes = [
            'Haushalte' => 'households',
            'Gewerbe' => 'commerce',
            'Wirtschaft' => 'industry',
            'Kommunen' => 'municipal',
        ];
        foreach ($cells as $index => $cell) {
            $cell = trim(str_replace("\u{FEFF}", '', $cell));
            $field = $exact[$cell] ?? null;
            if (null === $field) {
                foreach ($prefixes as $prefix => $candidate) {
                    if (!str_starts_with($cell, $prefix)) {
                        continue;
                    }
                    $field = $candidate;
                    break;
                }
            }
            if (null !== $field) {
                $map[$field] = $index;
            }
        }
        if (in_array(null, $map, true)) {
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
