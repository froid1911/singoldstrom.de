<?php

declare(strict_types=1);

namespace App\Tests\Unit\Place;

use App\Place\RegionAggregator;
use PHPUnit\Framework\TestCase;

final class RegionAggregatorTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function plz(string $plz, float $kwp, int $units, float $storageKwh): array
    {
        return [
            'pv' => [
                'operating' => ['kwp' => $kwp, 'units' => $units, 'fallbackKwp' => $kwp / 4],
                'operatingByYear' => [
                    '2025' => ['kwp' => $kwp / 2, 'units' => intdiv($units, 2)],
                    '2026' => ['kwp' => $kwp / 2, 'units' => $units - intdiv($units, 2)],
                ],
                'buildout' => [
                    '2025' => ['addedKwp' => $kwp / 2, 'addedUnits' => 1, 'removedKwp' => 0.0, 'removedUnits' => 0],
                    '2026' => ['addedKwp' => $kwp / 2, 'addedUnits' => 1, 'removedKwp' => 1.0, 'removedUnits' => 1],
                ],
                'usage' => ['household' => ['kwp' => $kwp, 'units' => $units]],
                'location' => ['building' => ['kwp' => $kwp, 'units' => $units]],
                'balcony' => [
                    'operating' => ['units' => 1, 'kwp' => 0.8],
                    'byYear' => ['2024' => ['added' => 1, 'kwp' => 0.8]],
                    'operatingByYear' => ['2024' => 1],
                ],
                'buckets' => [
                    ['azimuthDeg' => 0, 'tiltDeg' => 30, 'factor' => 1.0, 'totalKwp' => $kwp, 'unitCount' => $units],
                    ['azimuthDeg' => -90, 'tiltDeg' => 30, 'factor' => 1.0, 'totalKwp' => 1.0, 'unitCount' => 1],
                ],
            ],
            'storage' => [
                'operating' => ['kwh' => $storageKwh, 'kw' => $storageKwh / 2, 'units' => 2],
                'operatingByYear' => ['2026' => ['kwh' => $storageKwh, 'units' => 2]],
                'buildout' => ['2026' => [
                    'addedKwh' => $storageKwh,
                    'addedUnits' => 2,
                    'removedKwh' => 0.0,
                    'removedUnits' => 0,
                ]],
            ],
            'hydro' => ['operating' => ['kw' => 5.0, 'units' => 1]],
            'points' => [
                [
                    'id' => $plz . '-A',
                    'kind' => 'pv-roof',
                    'latitude' => 52.5,
                    'longitude' => 13.5,
                    'kw' => $kwp / 10,
                    'kwh' => null,
                    'commissioned' => null,
                    'name' => null,
                    'municipal' => true,
                ],
                [
                    'id' => $plz . '-B',
                    'kind' => 'storage',
                    'latitude' => 52.51,
                    'longitude' => 13.51,
                    'kw' => $storageKwh / 2,
                    'kwh' => $storageKwh,
                    'commissioned' => null,
                    'name' => null,
                    'municipal' => true,
                ],
            ],
        ];
    }

    public function testSumsEverySectionAndMergesOrientationBuckets(): void
    {
        $aggregator = new RegionAggregator(withPoints: true);
        $aggregator->add(self::plz('10317', 100.0, 10, 100.0));
        $aggregator->add(self::plz('10115', 50.0, 5, 40.0));

        $result = $aggregator->result(maxPoints: 3);

        static::assertSame(['kwp' => 150.0, 'units' => 15, 'fallbackKwp' => 37.5], $result['pv']['operating']);
        static::assertSame(
            ['2025' => ['kwp' => 75.0, 'units' => 7], '2026' => ['kwp' => 75.0, 'units' => 8]],
            $result['pv']['operatingByYear'],
        );
        static::assertSame(
            [
                '2025' => ['addedKwp' => 75.0, 'addedUnits' => 2, 'removedKwp' => 0.0, 'removedUnits' => 0],
                '2026' => ['addedKwp' => 75.0, 'addedUnits' => 2, 'removedKwp' => 2.0, 'removedUnits' => 2],
            ],
            $result['pv']['buildout'],
        );
        static::assertSame(['household' => ['kwp' => 150.0, 'units' => 15]], $result['pv']['usage']);
        static::assertSame(['building' => ['kwp' => 150.0, 'units' => 15]], $result['pv']['location']);
        static::assertSame(['units' => 2, 'kwp' => 1.6], $result['pv']['balcony']['operating']);
        static::assertSame(['2024' => ['added' => 2, 'kwp' => 1.6]], $result['pv']['balcony']['byYear']);
        static::assertSame(['2024' => 2], $result['pv']['balcony']['operatingByYear']);
        static::assertSame(
            [
                ['azimuthDeg' => -90, 'tiltDeg' => 30, 'factor' => 1.0, 'totalKwp' => 2.0, 'unitCount' => 2],
                ['azimuthDeg' => 0, 'tiltDeg' => 30, 'factor' => 1.0, 'totalKwp' => 150.0, 'unitCount' => 15],
            ],
            $result['pv']['buckets'],
        );
        static::assertSame(['kwh' => 140.0, 'kw' => 70.0, 'units' => 4], $result['storage']['operating']);
        static::assertSame(['2026' => ['kwh' => 140.0, 'units' => 4]], $result['storage']['operatingByYear']);
        static::assertSame(
            ['2026' => ['addedKwh' => 140.0, 'addedUnits' => 4, 'removedKwh' => 0.0, 'removedUnits' => 0]],
            $result['storage']['buildout'],
        );
        static::assertSame(['kw' => 10.0, 'units' => 2], $result['hydro']['operating']);
        static::assertCount(3, $result['points']);
        static::assertSame('10317-B', $result['points'][0]['id']);
    }

    public function testOmitsPointsForLargeRegionsAndReturnsZeroStructureWhenEmpty(): void
    {
        $aggregator = new RegionAggregator();
        $aggregator->add(self::plz('10317', 100.0, 10, 100.0));
        $result = $aggregator->result();
        static::assertSame([], $result['points']);
        static::assertSame(100.0, $result['pv']['operating']['kwp']);

        $empty = new RegionAggregator(withPoints: true);
        $zero = $empty->result();
        static::assertSame(['kwp' => 0.0, 'units' => 0, 'fallbackKwp' => 0.0], $zero['pv']['operating']);
        static::assertSame([], $zero['pv']['operatingByYear']);
        static::assertSame([], $zero['pv']['buildout']);
        static::assertSame([], $zero['pv']['buckets']);
        static::assertSame(['kwh' => 0.0, 'kw' => 0.0, 'units' => 0], $zero['storage']['operating']);
        static::assertSame(['kw' => 0.0, 'units' => 0], $zero['hydro']['operating']);
        static::assertSame([], $zero['points']);
    }
}
