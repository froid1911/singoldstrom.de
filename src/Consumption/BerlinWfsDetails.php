<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Reads the sector split of the Berlin WFS detail layers. Households include night storage and heat pumps;
 * commerce includes Gewerbe and Lastgangkunde.
 */
final class BerlinWfsDetails
{
    /**
     * @return array<string, array{0: float, 1: float}> key => [households share, commercial share]
     */
    public static function shares(mixed $details, string $keyField): array
    {
        if (!is_array($details)) {
            return [];
        }
        $shares = [];
        foreach ($details as $feature) {
            $attributes = is_array($feature) ? $feature['properties'] ?? null : null;
            if (!is_array($attributes)) {
                continue;
            }
            $rawKey = $attributes[$keyField] ?? null;
            if (!is_string($rawKey) && !is_int($rawKey)) {
                continue;
            }
            $key = trim((string) $rawKey);
            $households =
                self::number($attributes, 'verbr_haushalt')
                + self::number($attributes, 'verbr_nachtspeicher')
                + self::number($attributes, 'verbr_waermepumpe');
            $commercial = self::number($attributes, 'verbr_gewerbe') + self::number($attributes, 'verbr_lastgangkunde');
            $sum = $households + $commercial;
            if ('' !== $key && $sum > 0) {
                $shares[$key] = [$households / $sum, $commercial / $sum];
            }
        }

        return $shares;
    }

    /**
     * @param array<array-key, mixed> $attributes
     */
    private static function number(array $attributes, string $key): float
    {
        $value = $attributes[$key] ?? null;

        return is_numeric($value) ? max(0.0, (float) $value) : 0.0;
    }
}
