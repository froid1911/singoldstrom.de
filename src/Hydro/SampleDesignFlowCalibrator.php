<?php

declare(strict_types=1);

namespace App\Hydro;

use RuntimeException;

/**
 * Rough design flow from a sample window (PEGELONLINE's 31-day history or a one-year GloFAS series).
 * The target is scaled to the sample length, so a 30-day sample uses the same average full-load share.
 */
final readonly class SampleDesignFlowCalibrator
{
    private const int ITERATIONS = 60;

    /**
     * @param array<string, float> $daily Y-m-d => daily mean discharge in m³/s
     */
    public function calibrate(array $daily, float $targetHoursPerYear): float
    {
        $flows = array_values(array_filter($daily, static fn(float $flow): bool => $flow >= 0.0));
        if ([] === $flows) {
            throw new RuntimeException('no daily values');
        }
        $targetPerDay = $targetHoursPerYear / 365.0;
        $low = 1e-6;
        $high = (max($flows) * 1000.0) + 1.0;
        if (self::hoursPerDay($flows, $low) < $targetPerDay) {
            throw new RuntimeException('target full-load hours cannot be reached with this sample');
        }
        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $middle = ($low + $high) / 2;
            if (self::hoursPerDay($flows, $middle) > $targetPerDay) {
                $low = $middle;

                continue;
            }
            $high = $middle;
        }

        return round(($low + $high) / 2, 4);
    }

    /**
     * @param list<float> $flows
     */
    private static function hoursPerDay(array $flows, float $designFlow): float
    {
        $hours = 0.0;
        foreach ($flows as $flow) {
            $hours += min(1.0, $flow / $designFlow) * 24.0;
        }

        return $hours / count($flows);
    }
}
