<?php

declare(strict_types=1);

namespace App\Tests\Unit\Mastr;

use App\Enum\Orientation;
use App\Enum\PvLocation;
use App\Enum\PvUsage;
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
        yield ['unter 5 Grad (horizontal)', TiltClass::Horizontal];
        yield ['5 - 20 Grad', TiltClass::From5To20];
        yield ['21 - 40 Grad', TiltClass::From21To40];
        yield ['41 - 60 Grad', TiltClass::From41To60];
        yield ['61 - 89 Grad', TiltClass::From61To89];
        yield ['90 Grad (vertikal)', TiltClass::Vertical];
        yield ['Nachgeführt', TiltClass::Tracked];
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
        yield ['Gebäudesolaranlage', PvLocation::Building];
        yield ['Freiflächensolaranlage', PvLocation::Ground];
        yield ['Steckerfertige Solaranlage (sog. Balkonkraftwerk)', PvLocation::Balcony];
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

    /**
     * @return iterable<array{?string, PvUsage}>
     */
    public static function usages(): iterable
    {
        yield ['Haushalt', PvUsage::Household];
        yield ['Gewerbe, Handel und Dienstleistungen', PvUsage::Commercial];
        yield ['Industrie', PvUsage::Industry];
        yield ['Landwirtschaft', PvUsage::Agriculture];
        yield ['Öffentliches Gebäude', PvUsage::Public];
        yield ['Sonstige', PvUsage::Other];
        yield [null, PvUsage::Unknown];
    }

    #[DataProvider('usages')]
    public function testUsage(?string $label, PvUsage $expected): void
    {
        static::assertSame($expected, new CatalogMapper()->usage($label));
    }

    public function testResolvesCatalogIds(): void
    {
        $mapper = new CatalogMapper()->withCatalog(['699' => 'Süd', '35' => 'In Betrieb']);

        static::assertSame(Orientation::South, $mapper->orientation('699'));
        static::assertSame(UnitStatus::Operating, $mapper->status('35'));
        static::assertSame('unbekannt', $mapper->label('unbekannt'));
    }
}
