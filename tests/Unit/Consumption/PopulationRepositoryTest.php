<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\PopulationFile;
use App\Consumption\PopulationRepository;
use App\Entity\Place;
use App\Enum\PlaceKind;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class PopulationRepositoryTest extends TestCase
{
    private static function repository(): PopulationRepository
    {
        return new PopulationRepository(
            new PopulationFile(dirname(__DIR__, 3) . '/resources/consumption/population.json'),
        );
    }

    private static function place(string $plz, string $name, PlaceKind $kind, ?string $state = null): Place
    {
        return new Place(
            $plz,
            $name,
            0.0,
            0.0,
            new DateTimeImmutable('2026-12-20 10:00 UTC'),
            state: $state,
            kind: $kind,
        );
    }

    public function testFindsMunicipalityByAgs(): void
    {
        $row = self::repository()->find(self::place('86830', 'Schwabmünchen', PlaceKind::Plz), '09772200');

        static::assertNotNull($row);
        static::assertSame(15_512, $row['population']);
        static::assertSame('municipality', $row['scope']);
        static::assertStringContainsString('Schwabmünchen', $row['name']);
    }

    public function testFindsBerlinAndDistrictAndStateAndCountry(): void
    {
        $repo = self::repository();
        $berlin = $repo->find(self::place('10317', 'Berlin', PlaceKind::Plz), '11000000');
        static::assertNotNull($berlin);
        static::assertSame(3_700_577, $berlin['population']);

        $kreis = $repo->find(self::place('kreis-09772', 'Landkreis Augsburg', PlaceKind::Kreis), null);
        static::assertNotNull($kreis);
        static::assertGreaterThan(200_000, $kreis['population']);

        $state = $repo->find(self::place('land-bayern', 'Bayern', PlaceKind::State, 'Bayern'), null);
        static::assertNotNull($state);
        static::assertGreaterThan(10_000_000, $state['population']);

        $country = $repo->find(self::place('de', 'Deutschland', PlaceKind::Country), null);
        static::assertNotNull($country);
        static::assertSame(83_467_117, $country['population']);
    }

    public function testRejectsMissingOrInvalidData(): void
    {
        $repo = self::repository();
        static::assertNull($repo->find(self::place('10317', 'Berlin', PlaceKind::Plz), null));
        static::assertNull($repo->find(self::place('99999', 'Nirgendwo', PlaceKind::Plz), '99999999'));
        static::assertNull($repo->find(self::place('kreis-99999', 'Nirgendwo', PlaceKind::Kreis), null));
        static::assertNull($repo->find(self::place('land-unbekannt', 'Unbekannt', PlaceKind::State), null));
        static::assertNull($repo->find(self::place('99999', 'Nirgendwo', PlaceKind::Plz), 'invalid'));
    }

    public function testSourceMetadataIsExposed(): void
    {
        $source = new PopulationFile(dirname(__DIR__, 3) . '/resources/consumption/population.json')->source();

        static::assertNotNull($source);
        static::assertSame('Statistisches Bundesamt (Destatis)', $source['publisher']);
        static::assertStringContainsString('Gemeindeverzeichnis', $source['name']);
    }
}
