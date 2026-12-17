<?php

declare(strict_types=1);

namespace App\Tests\Unit\Mastr;

use App\Enum\Orientation;
use App\Enum\PvLocation;
use App\Enum\TiltClass;
use App\Enum\UnitStatus;
use App\Mastr\CatalogMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogMapperTest extends TestCase
{
    /**
     * @return iterable<array{?string, Orientation}>
     */
    public static function orientations(): iterable
    {
        yield ['Nord', Orientation::North];
        yield ['Nord-Ost', Orientation::NorthEast];
        yield ['Ost', Orientation::East];
        yield ['Süd-Ost', Orientation::SouthEast];
        yield ['Süd', Orientation::South];
        yield ['Süd-West', Orientation::SouthWest];
        yield ['West', Orientation::West];
        yield ['Nord-West', Orientation::NorthWest];
        yield ['Ost-West', Orientation::EastWest];
        yield ['nachgeführt', Orientation::Tracked];
        yield ['Nachführung zweiachsig', Orientation::Tracked];
        yield ['irgendwas', Orientation::Unknown];
        yield [null, Orientation::Unknown];
    }

    #[DataProvider('orientations')]
    public function testOrientation(?string $label, Orientation $expected): void
    {
        static::assertSame($expected, new CatalogMapper()->orientation($label));
    }

    /**
     * @return iterable<array{?string, TiltClass}>
     */
    public static function tilts(): iterable
    {
        yield ['< 20 Grad', TiltClass::Below20];
        yield ['20 - 40 Grad', TiltClass::From20To40];
        yield ['40 - 60 Grad', TiltClass::From40To60];
        yield ['> 60 Grad', TiltClass::Above60];
        yield ['Fassadenintegriert', TiltClass::Facade];
        yield ['?', TiltClass::Unknown];
        yield [null, TiltClass::Unknown];
    }

    #[DataProvider('tilts')]
    public function testTilt(?string $label, TiltClass $expected): void
    {
        static::assertSame($expected, new CatalogMapper()->tilt($label));
    }

    /**
     * @return iterable<array{?string, UnitStatus}>
     */
    public static function statuses(): iterable
    {
        yield ['In Planung', UnitStatus::Planned];
        yield ['In Betrieb', UnitStatus::Operating];
        yield ['Vorübergehend stillgelegt', UnitStatus::TemporarilyDecommissioned];
        yield ['Endgültig stillgelegt', UnitStatus::Decommissioned];
        yield ['31', UnitStatus::Planned];
        yield ['38', UnitStatus::Decommissioned];
        yield ['999', UnitStatus::Operating];
        yield [null, UnitStatus::Operating];
    }

    #[DataProvider('statuses')]
    public function testStatus(?string $label, UnitStatus $expected): void
    {
        static::assertSame($expected, new CatalogMapper()->status($label));
    }

    /**
     * @return iterable<array{?string, PvLocation}>
     */
    public static function locations(): iterable
    {
        yield ['Bauliche Anlagen (Hausdach, Gebäude und Fassade)', PvLocation::Building];
        yield ['Bauliche Anlagen (Sonstige)', PvLocation::Other];
        yield ['Freifläche', PvLocation::Ground];
        yield ['Steckerfertige Erzeugungsanlage (sog. Plug-In- oder Balkonkraftwerk)', PvLocation::Balcony];
        yield [null, PvLocation::Other];
    }

    #[DataProvider('locations')]
    public function testLocation(?string $label, PvLocation $expected): void
    {
        static::assertSame($expected, new CatalogMapper()->location($label));
    }

    public function testResolvesCatalogIds(): void
    {
        $mapper = new CatalogMapper()->withCatalog(['699' => 'Süd', '35' => 'In Betrieb']);

        static::assertSame(Orientation::South, $mapper->orientation('699'));
        static::assertSame(UnitStatus::Operating, $mapper->status('35'));
        static::assertSame('unbekannt', $mapper->label('unbekannt'));
    }
}
