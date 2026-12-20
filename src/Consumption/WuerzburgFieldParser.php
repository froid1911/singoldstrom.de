<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Parses individual fields of the Würzburg/Mainfranken Netze Open Data records.
 */
final class WuerzburgFieldParser
{
    public static function municipal(mixed $value): bool
    {
        if (is_string($value)) {
            return 'kommunal' === mb_strtolower(trim($value));
        }
        if (!is_array($value)) {
            return false;
        }
        foreach ($value as $entry) {
            if (is_string($entry) && 'kommunal' === mb_strtolower(trim($entry))) {
                return true;
            }
        }

        return false;
    }

    public static function year(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 2000 ? $value : null;
        }
        if (!is_string($value) || 1 !== preg_match('/^(\d{4})/', trim($value), $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return $value >= 0 ? (float) $value : null;
        }
        if (!is_string($value) || !is_numeric(trim($value))) {
            return null;
        }

        return max(0.0, (float) trim($value));
    }
}
