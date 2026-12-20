<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Sums orientation plane buckets (azimuth/tilt/factor) across postal codes.
 */
final class RegionBucketAggregator
{
    /** @var array<string, array{azimuthDeg: int, tiltDeg: int, factor: float, totalKwp: float, unitCount: int}> */
    private array $buckets = [];

    /**
     * @param list<array<array-key, mixed>> $buckets
     */
    public function add(array $buckets): void
    {
        foreach ($buckets as $bucket) {
            $azimuth = Aggregate::int($bucket, 'azimuthDeg');
            $tilt = Aggregate::int($bucket, 'tiltDeg');
            $factor = Aggregate::float($bucket, 'factor');
            $key = sprintf('%d|%d|%.3f', $azimuth, $tilt, $factor);
            $current = $this->buckets[$key] ?? [
                'azimuthDeg' => $azimuth,
                'tiltDeg' => $tilt,
                'factor' => $factor,
                'totalKwp' => 0.0,
                'unitCount' => 0,
            ];
            $current['totalKwp'] += Aggregate::float($bucket, 'totalKwp');
            $current['unitCount'] += Aggregate::int($bucket, 'unitCount');
            $this->buckets[$key] = $current;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function result(): array
    {
        ksort($this->buckets);
        $out = [];
        foreach ($this->buckets as $bucket) {
            $out[] = [
                'azimuthDeg' => $bucket['azimuthDeg'],
                'tiltDeg' => $bucket['tiltDeg'],
                'factor' => $bucket['factor'],
                'totalKwp' => round($bucket['totalKwp'], 1),
                'unitCount' => $bucket['unitCount'],
            ];
        }

        return $out;
    }
}
