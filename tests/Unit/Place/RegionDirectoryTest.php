<?php

declare(strict_types=1);

namespace App\Tests\Unit\Place;

use App\Enum\PlaceKind;
use App\Place\RegionDirectory;
use App\Place\RegionEntry;
use PHPUnit\Framework\TestCase;

final class RegionDirectoryTest extends TestCase
{
    private static function directory(): RegionDirectory
    {
        return new RegionDirectory(__DIR__ . '/../../../resources/plz/regions.json');
    }

    public function testContainsGermanyStatesCitiesAndBerlinBoroughs(): void
    {
        $directory = self::directory();

        $germany = $directory->find('de');
        static::assertInstanceOf(RegionEntry::class, $germany);
        static::assertSame(PlaceKind::Country, $germany->kind);
        static::assertSame('Deutschland', $germany->displayName);
        static::assertSame(10815, $germany->plzCount());

        $berlin = $directory->find('stadt-berlin');
        static::assertInstanceOf(RegionEntry::class, $berlin);
        static::assertSame(PlaceKind::City, $berlin->kind);
        static::assertSame('Berlin', $berlin->displayName);
        static::assertSame('Berlin', $berlin->state);
        static::assertSame('de', $berlin->parent);
        static::assertSame(190, $berlin->plzCount());
        static::assertContains('10317', $berlin->postalCodes);

        $lichtenberg = $directory->find('bezirk-berlin-lichtenberg');
        static::assertInstanceOf(RegionEntry::class, $lichtenberg);
        static::assertSame(PlaceKind::District, $lichtenberg->kind);
        static::assertSame('Berlin-Lichtenberg', $lichtenberg->displayName);
        static::assertSame('stadt-berlin', $lichtenberg->parent);
        static::assertContains('10317', $lichtenberg->postalCodes);

        $kreis = $directory->find('kreis-09772');
        static::assertInstanceOf(RegionEntry::class, $kreis);
        static::assertSame(PlaceKind::Kreis, $kreis->kind);
        static::assertSame('Landkreis Augsburg', $kreis->displayName);

        static::assertNull($directory->find('unbekannt'));
        static::assertNull($directory->find('de!'));
    }

    public function testChildrenAndRanking(): void
    {
        $directory = self::directory();

        $boroughs = $directory->children('stadt-berlin');
        static::assertCount(12, $boroughs);
        static::assertSame(
            ['Berlin-Charlottenburg-Wilmersdorf', 'Berlin-Friedrichshain-Kreuzberg'],
            array_column(array_slice($boroughs, 0, 2), 'displayName'),
        );

        $berlin = $directory->ranked('berlin');
        static::assertSame('stadt-berlin', $berlin[0]['entry']->key);
        static::assertSame(1, $berlin[0]['rank']);
        $districtNames = array_column(
            array_map(static fn(array $match): RegionEntry => $match['entry'], $berlin),
            'displayName',
        );
        static::assertContains('Berlin-Lichtenberg', $districtNames);

        $munich = $directory->ranked('muenchen');
        static::assertSame('stadt-muenchen', $munich[0]['entry']->key);

        $germany = $directory->ranked('Deutschland');
        static::assertSame('de', $germany[0]['entry']->key);

        $lichtenberg = $directory->ranked('Lichtenberg');
        static::assertSame('bezirk-berlin-lichtenberg', $lichtenberg[0]['entry']->key);
        $keys = array_map(static fn(array $match): string => $match['entry']->key, $lichtenberg);
        static::assertContains('bezirk-berlin-lichtenberg', $keys);

        static::assertSame([], $directory->ranked('X'));
        static::assertSame([], $directory->ranked(''));
    }

    public function testSearchArrayContainsKindAndLevel(): void
    {
        $region = self::directory()->find('bezirk-berlin-lichtenberg');
        static::assertInstanceOf(RegionEntry::class, $region);

        $data = $region->toSearchArray();
        static::assertSame('area', $data['kind']);
        static::assertSame('bezirk-berlin-lichtenberg', $data['key']);
        static::assertSame('district', $data['level']);
        static::assertSame('Berlin-Lichtenberg', $data['displayName']);
        static::assertSame(12, $data['plzCount']);
        static::assertFalse($data['known']);
    }
}
