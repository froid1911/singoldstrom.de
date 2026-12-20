<?php

declare(strict_types=1);

namespace App\Tests\Functional\Consumption;

use App\Consumption\ConsumptionData;
use App\Consumption\ConsumptionResolver;
use App\Consumption\ConsumptionSource;
use App\Consumption\ConsumptionSourceRegistry;
use App\Entity\Place;
use App\Enum\PlaceKind;
use App\Tests\Support\ConsumptionFixture;
use App\Tests\Support\TestPlace;
use DateTimeImmutable;
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Covers the consumption resolver precedence: local default, configured override, Berlin WFS, UBA KomET and the
 * nationwide population estimate for municipalities, districts, states and Germany.
 */
final class ConsumptionSourceTest extends KernelTestCase
{
    #[Override]
    protected function setUp(): void
    {
        static::bootKernel();
        ConsumptionFixture::clearCache(static::getContainer());
    }

    private static function resolver(): ConsumptionResolver
    {
        $resolver = static::getContainer()->get(ConsumptionResolver::class);
        static::assertInstanceOf(ConsumptionResolver::class, $resolver);

        return $resolver;
    }

    private static function place(
        string $plz,
        string $name,
        PlaceKind $kind = PlaceKind::Plz,
        ?string $state = null,
        ?string $district = null,
        ?string $municipalityKey = null,
    ): Place {
        return new Place(
            $plz,
            $name,
            52.5,
            13.4,
            new DateTimeImmutable('2026-12-20 10:00 UTC'),
            district: $district,
            state: $state,
            municipalityKey: $municipalityKey,
            kind: $kind,
        );
    }

    public function testRegistryFiltersByPlaceAndExposesWarmableSources(): void
    {
        $registry = static::getContainer()->get(ConsumptionSourceRegistry::class);
        static::assertInstanceOf(ConsumptionSourceRegistry::class, $registry);

        $keys = static function (Place $place) use ($registry): array {
            $sources = $registry->forPlace($place);
            return array_map(static fn(ConsumptionSource $source): string => $source->descriptor()->key, $sources);
        };

        static::assertSame(
            ['berlin-open-data', 'uba-komet', 'estimate'],
            $keys(self::place('10115', 'Berlin', state: 'Berlin')),
        );
        static::assertSame(
            ['wuerzburg-mfn', 'uba-komet', 'estimate'],
            $keys(self::place('97070', 'Würzburg', state: 'Bayern')),
        );
        static::assertSame(['uba-komet', 'estimate'], $keys(self::place('80331', 'München', state: 'Bayern')));
        static::assertSame(
            ['berlin-open-data', 'uba-komet'],
            array_map(
                static fn(ConsumptionSource $source): string => $source->descriptor()->key,
                $registry->warmable(),
            ),
        );
    }

    public function testDefaultPlaceUsesLocalPlan(): void
    {
        $data = self::resolver()->resolve(TestPlace::default());

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_LOCAL, $data->quality);
        static::assertSame(76_500.0, $data->annualMwh());
        static::assertSame(0.44, $data->reportRenewableShare);
        static::assertSame('Energienutzungsplan Lech-Wertach', $data->sourceName);
        static::assertTrue($data->assumptionDay);
    }

    public function testConfiguredOverrideWinsForNonDefaultPlace(): void
    {
        $data = self::resolver()->resolve(self::place('10317', 'Berlin', state: 'Berlin'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_CONFIGURED, $data->quality);
        static::assertSame(5000.0, $data->annualMwh());
        static::assertSame('configured', $data->scenarioSource());
    }

    public function testBerlinWfsServesDistrictCityAndPostalCode(): void
    {
        ConsumptionFixture::mockBerlin(static::getContainer());
        $resolver = self::resolver();

        $district = $resolver->resolve(self::place(
            'bezirk-berlin-lichtenberg',
            'Berlin',
            PlaceKind::District,
            'Berlin',
            'Lichtenberg',
        ));
        static::assertNotNull($district);
        static::assertSame(ConsumptionData::QUALITY_OFFICIAL, $district->quality);
        static::assertSame('berlin-open-data', $district->sourceKey);
        static::assertSame(2025, $district->dataYear);
        static::assertNotNull($district->fetchedAt);
        static::assertEqualsWithDelta(620_240.0, $district->annualMwh(), 1.0);

        $city = $resolver->resolve(self::place('stadt-berlin', 'Berlin', PlaceKind::City, 'Berlin'));
        static::assertNotNull($city);
        static::assertEqualsWithDelta(2_914_340.0, $city->annualMwh(), 1.0);

        $plz = $resolver->resolve(self::place('10115', 'Berlin', state: 'Berlin'));
        static::assertNotNull($plz);
        static::assertEqualsWithDelta(117_710.0, $plz->annualMwh(), 1.0);
    }

    public function testRlpEnergieatlasProvidesMunicipalConsumption(): void
    {
        ConsumptionFixture::mockRlp(static::getContainer());

        $data = self::resolver()
            ->resolve(self::place('55116', 'Mainz', state: 'Rheinland-Pfalz', municipalityKey: '07315000'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_OFFICIAL, $data->quality);
        static::assertSame('rlp-energieatlas', $data->sourceKey);
        static::assertSame(2023, $data->dataYear);
        static::assertEqualsWithDelta(1_320_291.6, $data->annualMwh(), 1.0);
        static::assertStringContainsString('Energieatlas RLP', $data->method ?? '');
    }

    public function testFrankfurtOpenDataProvidesCityConsumption(): void
    {
        ConsumptionFixture::mockFrankfurt(static::getContainer());

        $data = self::resolver()->resolve(self::place('60311', 'Frankfurt am Main', state: 'Hessen'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_OFFICIAL, $data->quality);
        static::assertSame('frankfurt-open-data', $data->sourceKey);
        static::assertSame(2024, $data->dataYear);
        static::assertEqualsWithDelta(6_427_689.0, $data->annualMwh(), 1.0);
        static::assertSame(890_984.0, $data->householdsMwh);
        static::assertSame(5_536_705.0, $data->commercialMwh);
    }

    public function testWuerzburgMainfrankenNetzeProvidesMunicipalConsumption(): void
    {
        ConsumptionFixture::mockWuerzburg(static::getContainer());

        $data = self::resolver()->resolve(self::place('97070', 'Würzburg', state: 'Bayern'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_OFFICIAL, $data->quality);
        static::assertSame('wuerzburg-mfn', $data->sourceKey);
        static::assertSame(2022, $data->dataYear);
        static::assertEqualsWithDelta(134_151.0, $data->householdsMwh, 0.1);
        static::assertEqualsWithDelta(447_978.7, $data->commercialMwh, 0.1);
        static::assertEqualsWithDelta(7_317.6, $data->municipalMwh, 0.1);
        static::assertEqualsWithDelta(589_447.3, $data->annualMwh(), 0.2);
        static::assertStringContainsString('Mainfranken Netze', $data->method ?? '');
    }

    public function testWuerzburgNameAliasResolvesZellAmMain(): void
    {
        ConsumptionFixture::mockWuerzburg(static::getContainer());

        $data = self::resolver()->resolve(self::place('97299', 'Zell am Main', state: 'Bayern'));

        static::assertNotNull($data);
        static::assertSame('wuerzburg-mfn', $data->sourceKey);
    }

    public function testStuttgartOpenDataProvidesCityConsumption(): void
    {
        ConsumptionFixture::mockStuttgart(static::getContainer());

        $data = self::resolver()
            ->resolve(self::place('stadt-stuttgart', 'Stuttgart', PlaceKind::City, 'Baden-Württemberg'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_OFFICIAL, $data->quality);
        static::assertSame('stuttgart-open-data', $data->sourceKey);
        static::assertSame(2022, $data->dataYear);
        static::assertEqualsWithDelta(3_266_600.0, $data->annualMwh(), 0.1);
        static::assertEqualsWithDelta(979_980.0, $data->householdsMwh, 0.1);
        static::assertStringContainsString('Sektoraufteilung', $data->method ?? '');
        static::assertSame('Baden-Württemberg', $data->state);
        static::assertSame(['households', 'commercial', 'municipal'], $data->estimatedSectors);
    }

    public function testHamburgEnergyBalanceProvidesCityStateConsumption(): void
    {
        ConsumptionFixture::mockHamburg(static::getContainer());

        $data = self::resolver()->resolve(self::place('stadt-hamburg', 'Hamburg', PlaceKind::City, 'Hamburg'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_OFFICIAL, $data->quality);
        static::assertSame('hamburg-energy-balance', $data->sourceKey);
        static::assertSame(2024, $data->dataYear);
        static::assertEqualsWithDelta(10_107_457.2, $data->annualMwh(), 0.1);
        static::assertEqualsWithDelta(3_032_091.2, $data->householdsMwh, 0.1);
        static::assertEqualsWithDelta(7_075_366.0, $data->commercialMwh, 0.1);
        static::assertStringContainsString('Energiebilanz Hamburg', $data->method ?? '');
        static::assertSame('Hamburg', $data->state);
        static::assertSame(['municipal'], $data->unreportedSectors);
    }

    public function testKomETProvidesReportedMunicipalConsumption(): void
    {
        ConsumptionFixture::mockKomet(static::getContainer());

        $data = self::resolver()
            ->resolve(self::place('30159', 'Hannover', state: 'Niedersachsen', municipalityKey: '03241001'));

        static::assertNotNull($data);
        static::assertSame(ConsumptionData::QUALITY_REPORTED, $data->quality);
        static::assertSame('uba-komet', $data->sourceKey);
        static::assertSame(2024, $data->dataYear);
        static::assertGreaterThan(2_000_000.0, $data->annualMwh());
        static::assertStringContainsString('KomET', $data->method ?? '');
    }

    public function testEstimateCoversMunicipalityDistrictStateAndCountry(): void
    {
        $resolver = self::resolver();
        $municipality = $resolver->resolve(self::place(
            '80331',
            'München',
            state: 'Bayern',
            municipalityKey: '09162000',
        ));
        static::assertNotNull($municipality);
        static::assertSame(ConsumptionData::QUALITY_ESTIMATED, $municipality->quality);
        static::assertNotNull($municipality->population);
        static::assertEqualsWithDelta($municipality->population * 5.0, $municipality->annualMwh(), 0.01);
        static::assertStringContainsString('München', $municipality->method ?? '');
        static::assertSame(['households', 'commercial', 'municipal'], $municipality->estimatedSectors);

        $district = $resolver->resolve(self::place('kreis-09772', 'Landkreis Augsburg', PlaceKind::Kreis, 'Bayern'));
        static::assertNotNull($district);
        static::assertSame(ConsumptionData::QUALITY_ESTIMATED, $district->quality);
        static::assertGreaterThan(200_000.0, $district->annualMwh());

        $state = $resolver->resolve(self::place('land-bayern', 'Bayern', PlaceKind::State, 'Bayern'));
        static::assertNotNull($state);
        static::assertSame(ConsumptionData::QUALITY_ESTIMATED, $state->quality);
        static::assertGreaterThan(10_000_000.0, $state->annualMwh());

        $country = $resolver->resolve(self::place('de', 'Deutschland', PlaceKind::Country));
        static::assertNotNull($country);
        static::assertSame(ConsumptionData::QUALITY_ESTIMATED, $country->quality);
        static::assertGreaterThan(400_000_000.0, $country->annualMwh());
        static::assertNull($country->state);
    }

    public function testUnknownDistrictWithoutPopulationYieldsNoConsumption(): void
    {
        $data = self::resolver()->resolve(self::place('kreis-99999', 'Nirgendwo', PlaceKind::Kreis, 'Nirgendwo'));
        static::assertNull($data);
    }
}
