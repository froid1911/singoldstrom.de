<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\AggregateBalcony;
use PHPUnit\Framework\TestCase;

final class AggregateBalconyTest extends TestCase
{
    /**
     * @param array<string, array{units: int, kwp: float}> $years
     * @param array<string, int> $operatingByYear
     *
     * @return array<string, mixed>
     */
    private static function aggregate(
        int $units,
        float $kwp,
        int $pvUnits,
        array $years = [],
        array $operatingByYear = [],
    ): array {
        $balconyByYear = [];
        foreach ($years as $year => $row) {
            $balconyByYear[$year] = ['added' => $row['units'], 'kwp' => $row['kwp']];
        }

        return [
            'pv' => [
                'operating' => ['kwp' => 100.0, 'units' => $pvUnits, 'fallbackKwp' => 0.0],
                'balcony' => [
                    'operating' => ['units' => $units, 'kwp' => $kwp],
                    'byYear' => $balconyByYear,
                    'operatingByYear' => $operatingByYear,
                ],
            ],
        ];
    }

    public function testWithoutBalconyUnits(): void
    {
        $data = new AggregateBalcony(3)->balcony(self::aggregate(0, 0.0, 10), 2026);

        static::assertSame(0, $data['units']);
        static::assertNull($data['kwp']);
        static::assertSame(0.0, $data['shareOfUnits']);
        static::assertSame(0, $data['addedThisYear']);
        static::assertSame([], $data['byYear']);
        static::assertSame(
            ['added' => 0, 'addedKwp' => null],
            new AggregateBalcony(3)->addedInYear(self::aggregate(0, 0.0, 10), 2024),
        );
    }

    public function testShowsCapacityWhenAllYearsAreVisible(): void
    {
        $aggregate = self::aggregate(
            4,
            3.2,
            20,
            ['2025' => ['units' => 3, 'kwp' => 2.4], '2026' => ['units' => 3, 'kwp' => 2.4]],
            ['2025' => 2, '2026' => 2],
        );
        $data = new AggregateBalcony(3)->balcony($aggregate, 2026);

        static::assertSame(4, $data['units']);
        static::assertSame(3.2, $data['kwp']);
        static::assertSame(0.2, $data['shareOfUnits']);
        static::assertSame(3, $data['addedThisYear']);
        static::assertSame(
            [
                ['year' => 2025, 'added' => 3, 'addedKwp' => 2.4],
                ['year' => 2026, 'added' => 3, 'addedKwp' => 2.4],
            ],
            $data['byYear'],
        );
    }

    public function testHidesTotalWhenHiddenYearsSingleOutFewDevices(): void
    {
        $aggregate = self::aggregate(
            5,
            4.0,
            25,
            ['2024' => ['units' => 1, 'kwp' => 0.8], '2025' => ['units' => 4, 'kwp' => 3.2]],
            ['2024' => 1, '2025' => 4],
        );
        $data = new AggregateBalcony(3)->balcony($aggregate, 2026);

        static::assertSame(5, $data['units']);
        static::assertNull($data['kwp']);
        static::assertSame(0.2, $data['shareOfUnits']);
        static::assertSame(0, $data['addedThisYear']);
        static::assertSame(2024, $data['byYear'][0]['year']);
        static::assertNull($data['byYear'][0]['addedKwp']);
        static::assertSame(3.2, $data['byYear'][1]['addedKwp']);
    }

    public function testBelowMinGroupHidesTotal(): void
    {
        $data = new AggregateBalcony(3)->balcony(
            self::aggregate(2, 1.6, 20, ['2026' => ['units' => 3, 'kwp' => 2.4]], ['2026' => 2]),
            2026,
        );

        static::assertSame(2, $data['units']);
        static::assertNull($data['kwp']);
        static::assertSame(2.4, $data['byYear'][0]['addedKwp']);
    }
}
