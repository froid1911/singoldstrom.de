<?php

declare(strict_types=1);

namespace App\Estimation;

/**
 * Pure estimation: P(t) = Σ_bucket kWp × factor × GTI(t) / 1000 × PR.
 */
final class GenerationEstimator
{
    /**
     * @param list<array{kwp: float, factor: float, series: array<int, float|null>}> $buckets
     *
     * @return array<int, array{kw: float, irradiance: float}> timestamp => estimated kW and kWp-weighted GTI
     */
    public static function estimate(array $buckets, float $performanceRatio): array
    {
        $totalKwp = 0.0;
        $timestamps = [];
        foreach ($buckets as $bucket) {
            $totalKwp += $bucket['kwp'];
            foreach ($bucket['series'] as $timestamp => $value) {
                if (null === $value) {
                    continue;
                }

                $timestamps[$timestamp] = true;
            }
        }
        ksort($timestamps);

        $result = [];
        foreach (array_keys($timestamps) as $timestamp) {
            $kw = 0.0;
            $weighted = 0.0;
            foreach ($buckets as $bucket) {
                $gti = $bucket['series'][$timestamp] ?? 0.0;
                $kw += (($bucket['kwp'] * $bucket['factor'] * $gti) / 1000) * $performanceRatio;
                $weighted += $bucket['kwp'] * $gti;
            }
            $result[$timestamp] = [
                'kw' => round($kw, 2),
                'irradiance' => $totalKwp > 0 ? round($weighted / $totalKwp, 2) : 0.0,
            ];
        }

        return $result;
    }

    /**
     * Energy of a 15-minute series in kWh.
     *
     * @param iterable<float> $kwValues
     */
    public static function energyKwh(iterable $kwValues): float
    {
        $sum = 0.0;
        foreach ($kwValues as $kw) {
            $sum += $kw * 0.25;
        }

        return round($sum, 2);
    }
}
