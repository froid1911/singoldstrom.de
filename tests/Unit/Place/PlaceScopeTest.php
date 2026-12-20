<?php

declare(strict_types=1);

namespace App\Tests\Unit\Place;

use App\Entity\Place;
use App\Enum\PlaceKind;
use App\Place\PlaceKey;
use App\Place\PlaceScope;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PlaceScopeTest extends TestCase
{
    public function testEmptyScopeMatchesEveryPlace(): void
    {
        static::assertTrue(new PlaceScope()->matches(self::place('80331', 'München')));
        static::assertTrue(new PlaceScope()->matches(self::place('de', 'Deutschland', PlaceKind::Country)));
    }

    public function testCriteriaAreOredWhileFieldsInsideACriterionAreAnded(): void
    {
        $scope = new PlaceScope([
            ['states' => ['Berlin']],
            ['names' => ['Berlin']],
            ['keys' => ['stadt-berlin']],
            ['key_prefixes' => ['bezirk-berlin-']],
            ['kinds' => ['city'], 'names' => ['Hamburg'], 'states' => ['Hamburg']],
        ]);

        static::assertTrue($scope->matches(self::place('10115', 'Berlin', state: 'Berlin')));
        static::assertTrue($scope->matches(self::place('stadt-berlin', 'Berlin', PlaceKind::City, 'Berlin')));
        static::assertTrue($scope->matches(self::place(
            'bezirk-berlin-lichtenberg',
            'Berlin',
            PlaceKind::District,
            'Berlin',
        )));
        static::assertTrue($scope->matches(self::place('stadt-hamburg', 'Hamburg', PlaceKind::City, 'Hamburg')));
        static::assertFalse($scope->matches(self::place('stadt-hamburg', 'Hamburg', PlaceKind::City, null)));
        static::assertFalse($scope->matches(self::place('80331', 'München', state: 'Bayern')));
    }

    public function testStateCodesAreCanonicalAndMappingsAreValidated(): void
    {
        $scope = new PlaceScope([
            ['state_codes' => ['11']],
            ['state_codes' => ['09'], 'kinds' => ['city', 'plz'], 'names' => ['Würzburg']],
        ]);

        static::assertTrue($scope->matches(self::place('10115', 'Berlin', state: 'Berlin')));
        static::assertTrue($scope->matches(self::place('97070', 'Würzburg', PlaceKind::Plz, 'Bayern')));
        static::assertFalse($scope->matches(self::place('80331', 'München', state: 'Bayern')));
        static::assertFalse($scope->matches(self::place('20095', 'Hamburg', PlaceKind::City, 'Hamburg')));
        static::assertSame('02', \App\Place\PlaceState::code('Hamburg'));
        static::assertNull(\App\Place\PlaceState::code('Unbekannt'));
    }

    public function testInvalidConfigurationFailsFast(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown PlaceScope field');
        new PlaceScope([['state' => ['Berlin']]]);
    }

    public function testEmptyAndMalformedCriteriaAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PlaceScope([[]]);
    }

    public function testPlaceKeyExposesCanonicalValueAndKind(): void
    {
        $postal = self::place('10317', 'Berlin', state: 'Berlin');
        $key = PlaceKey::fromPlace($postal);
        static::assertSame('10317', $key->value);
        static::assertTrue($key->isPostalCode());
        static::assertFalse($key->isArea());

        $area = self::place('stadt-berlin', 'Berlin', PlaceKind::City, 'Berlin');
        $areaKey = PlaceKey::fromPlace($area);
        static::assertSame('stadt-berlin', $areaKey->value);
        static::assertFalse($areaKey->isPostalCode());
        static::assertTrue($areaKey->isArea());
    }

    public function testKeysAndAgsCanRestrictSources(): void
    {
        $scope = new PlaceScope([
            ['keys' => ['stadt-frankfurt-am-main'], 'ags' => ['06412000']],
            ['plz_prefixes' => ['97']],
        ]);

        static::assertTrue($scope->matches(self::place(
            'stadt-frankfurt-am-main',
            'Frankfurt am Main',
            PlaceKind::City,
            'Hessen',
            '06412000',
        )));
        static::assertFalse($scope->matches(self::place(
            'stadt-frankfurt-am-main',
            'Frankfurt am Main',
            PlaceKind::City,
            'Hessen',
            '06411000',
        )));
        static::assertTrue($scope->matches(self::place('97070', 'Würzburg', state: 'Bayern')));
        static::assertFalse($scope->matches(self::place('80331', 'München', state: 'Bayern')));
    }

    private static function place(
        string $plz,
        string $name,
        PlaceKind $kind = PlaceKind::Plz,
        ?string $state = null,
        ?string $ags = null,
    ): Place {
        return new Place(
            $plz,
            $name,
            50.0,
            10.0,
            new DateTimeImmutable('2026-12-20 10:00 UTC'),
            state: $state,
            municipalityKey: $ags,
            kind: $kind,
        );
    }
}
