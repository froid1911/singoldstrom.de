<?php

declare(strict_types=1);

namespace App\Tests\Unit\Estimation;

use App\Estimation\GenerationEstimator;
use PHPUnit\Framework\TestCase;

final class GenerationEstimatorTest extends TestCase
{
    public function testSumsBucketsWithPerformanceRatio(): void
    {
        $result = GenerationEstimator::estimate([
            ['kwp' => 1000.0, 'factor' => 1.0, 'series' => [100 => 500.0, 200 => 0.0]],
            ['kwp' => 500.0, 'factor' => 1.2, 'series' => [100 => 400.0, 200 => 100.0]],
        ], 0.8);

        // 1000 × 500/1000 × 0.8 + 500 × 1.2 × 400/1000 × 0.8 = 400 + 192
        static::assertSame(592.0, $result[100]['kw']);
        // kWp-weighted GTI: (1000×500 + 500×400) / 1500
        static::assertSame(466.67, $result[100]['irradiance']);
        static::assertSame(48.0, $result[200]['kw']);
        static::assertSame([100, 200], array_keys($result));
    }

    public function testMissingValuesCountAsZeroAndAllNullTimestampsAreSkipped(): void
    {
        $result = GenerationEstimator::estimate([
            ['kwp' => 10.0, 'factor' => 1.0, 'series' => [100 => null, 200 => 1000.0, 300 => null]],
            ['kwp' => 10.0, 'factor' => 1.0, 'series' => [100 => 1000.0]],
        ], 1.0);

        static::assertSame([100, 200], array_keys($result));
        static::assertSame(10.0, $result[100]['kw']);
        static::assertSame(10.0, $result[200]['kw']);
    }

    public function testEmptyInput(): void
    {
        static::assertSame([], GenerationEstimator::estimate([], 0.8));
        static::assertSame(
            0.0,
            GenerationEstimator::estimate([[
                'kwp' => 0.0,
                'factor' => 1.0,
                'series' => [1 => 5.0],
            ]], 0.8)[1]['irradiance'],
        );
    }

    public function testEnergyOfQuarterHours(): void
    {
        static::assertSame(150.0, GenerationEstimator::energyKwh([100.0, 200.0, 300.0]));
        static::assertSame(0.0, GenerationEstimator::energyKwh([]));
    }
}
