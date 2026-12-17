<?php

declare(strict_types=1);

namespace App\Tests\Unit\Estimation;

use App\Enum\Orientation;
use App\Enum\TiltClass;
use App\Estimation\OrientationMapper;
use App\Estimation\PlaneOfArray;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrientationMapperTest extends TestCase
{
    private function mapper(): OrientationMapper
    {
        return new OrientationMapper(0, 30, 35, 1.2);
    }

    /**
     * @return iterable<string, array{Orientation, int}>
     */
    public static function azimuths(): iterable
    {
        yield 'north' => [Orientation::North, 180];
        yield 'north-east' => [Orientation::NorthEast, -135];
        yield 'east' => [Orientation::East, -90];
        yield 'south-east' => [Orientation::SouthEast, -45];
        yield 'south' => [Orientation::South, 0];
        yield 'south-west' => [Orientation::SouthWest, 45];
        yield 'west' => [Orientation::West, 90];
        yield 'north-west' => [Orientation::NorthWest, 135];
        yield 'unknown falls back to south' => [Orientation::Unknown, 0];
    }

    #[DataProvider('azimuths')]
    public function testSinglePlaneAzimuth(Orientation $orientation, int $azimuth): void
    {
        $planes = $this->mapper()->planes($orientation, TiltClass::From21To40);

        static::assertEquals([new PlaneOfArray($azimuth, 30)], $planes);
    }

    /**
     * @return iterable<string, array{TiltClass, int}>
     */
    public static function tilts(): iterable
    {
        yield 'horizontal' => [TiltClass::Horizontal, 3];
        yield '5-20' => [TiltClass::From5To20, 13];
        yield '21-40' => [TiltClass::From21To40, 30];
        yield '41-60' => [TiltClass::From41To60, 50];
        yield '61-89' => [TiltClass::From61To89, 75];
        yield 'vertical (facade)' => [TiltClass::Vertical, 90];
        yield 'unknown falls back to 30' => [TiltClass::Unknown, 30];
    }

    #[DataProvider('tilts')]
    public function testTilt(TiltClass $tilt, int $degrees): void
    {
        static::assertSame($degrees, $this->mapper()->tilt($tilt));
        static::assertSame($degrees, $this->mapper()->planes(Orientation::South, $tilt)[0]->tilt);
    }

    public function testEastWestIsSplitIntoTwoHalves(): void
    {
        $planes = $this->mapper()->planes(Orientation::EastWest, TiltClass::From5To20);

        static::assertEquals([new PlaneOfArray(-90, 13, 0.5), new PlaneOfArray(90, 13, 0.5)], $planes);
    }

    public function testTrackedSystemsAreSouthWithFactor(): void
    {
        $expected = [new PlaneOfArray(0, 35, 1.0, 1.2)];

        static::assertEquals($expected, $this->mapper()->planes(Orientation::Tracked, TiltClass::Unknown));
        static::assertEquals($expected, $this->mapper()->planes(Orientation::South, TiltClass::Tracked));
    }

    public function testEveryCombinationYieldsFullWeight(): void
    {
        foreach (Orientation::cases() as $orientation) {
            foreach (TiltClass::cases() as $tilt) {
                $weight = array_sum(array_map(
                    static fn(PlaneOfArray $plane): float => $plane->weight,
                    $this->mapper()->planes($orientation, $tilt),
                ));
                static::assertEqualsWithDelta(1.0, $weight, 0.0001, $orientation->value . '/' . $tilt->value);
            }
        }
    }

    public function testFallbackDetection(): void
    {
        static::assertTrue($this->mapper()->isFallback(Orientation::Unknown, TiltClass::From21To40));
        static::assertTrue($this->mapper()->isFallback(Orientation::South, TiltClass::Unknown));
        static::assertFalse($this->mapper()->isFallback(Orientation::South, TiltClass::From21To40));
        static::assertSame('0/30/1', new PlaneOfArray(0, 30)->key());
    }
}
