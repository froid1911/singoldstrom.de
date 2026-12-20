<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Semicolon CSV helper for the Stuttgart Open Data energy export (German decimal commas).
 */
final class StuttgartCsv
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
     * @return array{year: int, feature: int, category: int, scope: int, unit: int, value: int}|null
     */
    public static function columns(array $cells): ?array
    {
        $map = [
            'year' => null,
            'feature' => null,
            'category' => null,
            'scope' => null,
            'unit' => null,
            'value' => null,
        ];
        foreach ($cells as $index => $cell) {
            $cell = trim(str_replace("\u{FEFF}", '', $cell));
            if ('Jahr' === $cell) {
                $map['year'] = $index;
                continue;
            }
            if ('Merkmal' === $cell) {
                $map['feature'] = $index;
                continue;
            }
            if ('Kategorie' === $cell) {
                $map['category'] = $index;
                continue;
            }
            if ('Ausprägung' === $cell) {
                $map['scope'] = $index;
                continue;
            }
            if ('Einheit' === $cell) {
                $map['unit'] = $index;
                continue;
            }
            if ('Anzahl' === $cell) {
                $map['value'] = $index;
            }
        }
        if (
            null === $map['year']
            || null === $map['feature']
            || null === $map['category']
            || null === $map['scope']
            || null === $map['unit']
            || null === $map['value']
        ) {
            return null;
        }

        return [
            'year' => $map['year'],
            'feature' => $map['feature'],
            'category' => $map['category'],
            'scope' => $map['scope'],
            'unit' => $map['unit'],
            'value' => $map['value'],
        ];
    }

    public static function number(string $value): ?float
    {
        $value = str_replace(' ', '', trim($value));
        if ('' === $value) {
            return null;
        }
        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }
        if (!is_numeric($value)) {
            return null;
        }

        return max(0.0, (float) $value);
    }
}
