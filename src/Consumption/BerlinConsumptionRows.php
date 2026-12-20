<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Normalises cached Berlin rows (lists of feature-like arrays) and looks up one row by PLZ or district.
 */
final class BerlinConsumptionRows
{
    /**
     * @param mixed $candidates
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(mixed $candidates): array
    {
        if (!is_array($candidates)) {
            return [];
        }
        $rows = [];
        foreach ($candidates as $row) {
            if (!is_array($row)) {
                continue;
            }

            /** @var array<string, mixed> $row */
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param mixed $rows
     *
     * @return array<string, mixed>|null
     */
    public static function row(mixed $rows, string $key): ?array
    {
        return self::findRow($rows, $key, static fn(string $value): string => $value);
    }

    /**
     * @param mixed $rows
     *
     * @return array<string, mixed>|null
     */
    public static function rowCaseInsensitive(mixed $rows, string $key): ?array
    {
        return self::findRow($rows, $key, mb_strtolower(...));
    }

    /**
     * @param mixed $rows
     *
     * @return array<string, mixed>|null
     */
    private static function findRow(mixed $rows, string $key, callable $normalize): ?array
    {
        $wanted = $normalize($key);
        foreach (self::rows($rows) as $row) {
            $candidate = is_string($row['key'] ?? null) ? $row['key'] : null;
            if (null === $candidate) {
                continue;
            }
            if ($normalize($candidate) === $wanted) {
                return $row;
            }
        }

        return null;
    }
}
