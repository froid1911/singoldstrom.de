<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Parses an optional "minLon,minLat,maxLon,maxLat" viewport parameter.
 */
final class BoundingBox
{
    /**
     * @return array{minLat: float, maxLat: float, minLon: float, maxLon: float}|null
     */
    public static function parse(?string $bbox): ?array
    {
        if (null === $bbox || '' === trim($bbox)) {
            return null;
        }
        $parts = array_map(trim(...), explode(',', $bbox));
        if (4 !== count($parts)) {
            return null;
        }
        foreach ($parts as $part) {
            if (!is_numeric($part)) {
                return null;
            }
        }
        [$minLon, $minLat, $maxLon, $maxLat] = array_map(static fn(string $part): float => (float) $part, $parts);
        if ($minLon >= $maxLon || $minLat >= $maxLat) {
            return null;
        }

        return [
            'minLat' => max(-90.0, $minLat),
            'maxLat' => min(90.0, $maxLat),
            'minLon' => max(-180.0, $minLon),
            'maxLon' => min(180.0, $maxLon),
        ];
    }
}
