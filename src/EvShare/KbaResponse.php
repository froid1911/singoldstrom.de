<?php

declare(strict_types=1);

namespace App\EvShare;

/**
 * Parses KBA feature collections: published share rows and municipality resolution by point.
 */
final class KbaResponse
{
    /**
     * @return list<array{ags: string, municipality: string, period: string, share: float}>
     */
    public static function parseFeatures(mixed $features): array
    {
        if (!is_array($features)) {
            return [];
        }
        $rows = [];
        foreach ($features as $feature) {
            $attributes = is_array($feature) && is_array($feature['attributes'] ?? null) ? $feature['attributes'] : [];
            $row = KbaRow::parse($attributes);
            if (null !== $row) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @return array{ags: string, municipality: string}|null
     */
    public static function resolveFeature(mixed $features): ?array
    {
        if (!is_array($features)) {
            return null;
        }
        $first = $features[0] ?? null;
        $attributes = is_array($first) && is_array($first['attributes'] ?? null) ? $first['attributes'] : [];
        $ags = $attributes['AGS'] ?? null;
        if (!is_string($ags) || 1 !== preg_match('/^\d{8}$/', $ags)) {
            return null;
        }
        $municipality = $attributes['Gemeinde'] ?? null;

        return ['ags' => $ags, 'municipality' => is_string($municipality) ? $municipality : ''];
    }
}
