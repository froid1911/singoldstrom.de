<?php

declare(strict_types=1);

namespace App\Tests\Functional\Germany;

use App\Charging\ChargingStationRecord;
use App\Entity\NationalChargingStation;
use App\Entity\Place;
use App\Entity\PlaceAggregate;
use App\Enum\ChargingType;
use App\Enum\PlaceKind;
use App\Place\PlaceRefresher;
use App\Place\PlaceResolver;
use App\Repository\OrientationBucketRepository;
use App\Tests\Functional\Api\ApiTestCase;
use App\Tests\Functional\Scenario\ReferenceYearBuilderTest;
use App\Tests\Support\ConsumptionFixture;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Override;

/**
 * Region places (?area=...) combine the per-postal-code aggregates, nationwide charging stations and the
 * place-specific live estimates.
 */
final class RegionApiTest extends ApiTestCase
{
    private function regionWorld(): void
    {
        static::mockTime(self::NOW);
        $this->client = static::createClient();
        $this->client->disableReboot();
        self::mockOpenMeteo();

        $em = self::em();
        $now = new DateTimeImmutable(self::NOW);
        $em->persist(new PlaceAggregate('10317', self::aggregate(100.0, 10, 80.0, 'BER-LICHTENBERG'), $now));
        $em->persist(new PlaceAggregate('10115', self::aggregate(50.0, 5, 20.0, 'BER-MITTE'), $now));
        $em->persist(new PlaceAggregate('80331', self::aggregate(200.0, 20, 100.0, 'MUC'), $now));
        foreach (self::stations() as $record) {
            $em->persist(new NationalChargingStation($record, $now));
        }
        $em->flush();
        $refresher = static::getContainer()->get(PlaceRefresher::class);
        static::assertInstanceOf(PlaceRefresher::class, $refresher);
        foreach (['stadt-berlin', 'bezirk-berlin-lichtenberg', 'de'] as $key) {
            $place = self::resolver()->findOrCreateArea($key);
            static::assertInstanceOf(Place::class, $place);
            $refresher->ensure($place);
        }
    }

    #[Override]
    protected function world(bool $withEstimates = true): void
    {
        $this->regionWorld();
    }

    /**
     * @return array<string, mixed>
     */
    private static function aggregate(float $kwp, int $units, float $storageKwh, string $prefix): array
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
                    '2026' => ['addedKwp' => $kwp / 2, 'addedUnits' => 1, 'removedKwp' => 0.0, 'removedUnits' => 0],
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
                ],
            ],
            'storage' => [
                'operating' => ['kwh' => $storageKwh, 'kw' => $storageKwh / 2, 'units' => 5],
                'operatingByYear' => ['2026' => ['kwh' => $storageKwh, 'units' => 5]],
                'buildout' => [
                    '2026' => ['addedKwh' => $storageKwh, 'addedUnits' => 5, 'removedKwh' => 0.0, 'removedUnits' => 0],
                ],
            ],
            'hydro' => ['operating' => ['kw' => 2.0, 'units' => 1]],
            'points' => [
                [
                    'id' => $prefix . '-PV',
                    'kind' => 'pv-roof',
                    'latitude' => 52.5,
                    'longitude' => 13.5,
                    'kw' => 30.0,
                    'kwh' => null,
                    'commissioned' => '2025-05',
                    'name' => null,
                    'municipal' => true,
                ],
                [
                    'id' => $prefix . '-STORAGE',
                    'kind' => 'storage',
                    'latitude' => 52.51,
                    'longitude' => 13.51,
                    'kw' => 10.0,
                    'kwh' => 20.0,
                    'commissioned' => '2026-01',
                    'name' => 'Speicher GmbH',
                    'municipal' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<ChargingStationRecord>
     */
    private static function stations(): array
    {
        return [
            new ChargingStationRecord(
                'BER-1',
                'Stadtwerke Berlin',
                'Frankfurter Allee 1',
                '10317',
                'Berlin',
                52.4979,
                13.4907,
                22.0,
                2,
                ['Type 2'],
                ChargingType::Normal,
                new DateTimeImmutable('2025-06-01'),
            ),
            new ChargingStationRecord(
                'BER-2',
                'Lade GmbH',
                'Frankfurter Allee 2',
                '10317',
                'Berlin',
                52.498,
                13.4908,
                50.0,
                4,
                ['CCS'],
                ChargingType::Fast,
                new DateTimeImmutable('2026-03-01'),
            ),
            new ChargingStationRecord(
                'BER-3',
                'Mitte GmbH',
                'Alexanderplatz 1',
                '10115',
                'Berlin',
                52.5219,
                13.4132,
                11.0,
                1,
                ['Type 2'],
                ChargingType::Normal,
                new DateTimeImmutable('2026-01-15'),
            ),
            new ChargingStationRecord(
                'MUC-1',
                'Stadtwerke München',
                'Marienplatz 1',
                '80331',
                'München',
                48.1372,
                11.5756,
                150.0,
                2,
                ['CCS'],
                ChargingType::Fast,
                new DateTimeImmutable('2026-02-01'),
            ),
        ];
    }

    private static function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    private static function resolver(): PlaceResolver
    {
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);

        return $resolver;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $url, int $expectedStatus = 200): array
    {
        $this->client->request('GET', $url);
        static::assertSame($expectedStatus, $this->client->getResponse()->getStatusCode(), $url);

        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testAreaDetailsAndSearch(): void
    {
        $this->regionWorld();

        $berlin = $this->json('/api/areas/stadt-berlin');
        static::assertSame('area', $berlin['kind']);
        static::assertSame('stadt-berlin', $berlin['key']);
        static::assertSame('city', $berlin['level']);
        static::assertSame('Berlin', $berlin['displayName']);
        static::assertSame(190, $berlin['plzCount']);
        static::assertTrue($berlin['dataAvailable']);
        static::assertArrayNotHasKey('plz', $berlin);

        $lichtenberg = $this->json('/api/areas/bezirk-berlin-lichtenberg');
        static::assertSame('district', $lichtenberg['level']);
        static::assertSame('Berlin-Lichtenberg', $lichtenberg['displayName']);
        static::assertSame(12, $lichtenberg['plzCount']);

        $germany = $this->json('/api/areas/de');
        static::assertSame('country', $germany['level']);
        static::assertSame('Deutschland', $germany['displayName']);
        static::assertGreaterThan(8000, $germany['plzCount']);

        $place = self::resolver()->findOrCreateArea('stadt-berlin');
        static::assertInstanceOf(Place::class, $place);
        static::assertSame(PlaceKind::City, $place->kind);
        static::assertTrue($place->isArea());
        static::assertContains('10317', $place->postalCodes);

        $this->json('/api/areas/unbekannt', 404);
        $this->json('/api/areas/Ungueltig', 400);
        $this->json('/api/summary?area=unbekannt', 404);
        $this->json('/api/summary?area=bad-key!', 400);

        $search = $this->json('/api/places/search?q=' . rawurlencode('Berlin'))['results'];
        static::assertIsArray($search);
        /** @var list<array<string, mixed>> $search */
        static::assertSame('area', $search[0]['kind']);
        static::assertSame('stadt-berlin', $search[0]['key']);
        static::assertSame('city', $search[0]['level']);
        static::assertLessThanOrEqual(20, count($search));
        $keys = array_column($search, 'key');
        static::assertContains('bezirk-berlin-lichtenberg', $keys);
        static::assertContains('10115', $keys);

        $munich = $this->json('/api/places/search?q=muenchen')['results'];
        static::assertIsArray($munich);
        /** @var list<array<string, mixed>> $munich */
        static::assertSame('area', $munich[0]['kind']);
        static::assertSame('stadt-muenchen', $munich[0]['key']);
        static::assertSame('München', $munich[0]['displayName']);
        static::assertContains('80331', array_column($munich, 'key'));

        $country = $this->json('/api/places/search?q=Deutschland')['results'];
        static::assertIsArray($country);
        static::assertSame('de', $country[0]['key']);

        // Region places are not part of the PLZ place list (import workflows and admin listings keep working)
        $places = $this->json('/api/places')['places'];
        static::assertIsArray($places);
        /** @var list<array<string, mixed>> $places */
        static::assertNotContains('stadt-berlin', array_column($places, 'plz'));
    }

    public function testSummaryAggregatesAcrossPostalCodesAndRefreshesLiveData(): void
    {
        $this->regionWorld();

        $berlin = $this->json('/api/summary?area=stadt-berlin');
        static::assertSame(
            ['installedKwp' => 150.0, 'unitCount' => 15, 'addedKwpThisYear' => 75.0, 'addedUnitsThisYear' => 8],
            $berlin['pv'],
        );
        static::assertSame(
            ['capacityKwh' => 100.0, 'unitCount' => 10, 'addedKwhThisYear' => 100.0, 'addedUnitsThisYear' => 10],
            $berlin['storage'],
        );
        /** @var array<string, mixed> $charging */
        $charging = $berlin['charging'];
        static::assertSame(3, $charging['stationCount']);
        static::assertSame(7, $charging['chargePointCount']);
        static::assertSame(4, $charging['fastChargePointCount']);
        static::assertSame(83.0, $charging['totalPowerKw']);
        static::assertSame(5, $charging['addedChargePointsThisYear']);
        /** @var array<string, mixed> $live */
        $live = $berlin['live'];
        static::assertGreaterThan(0.0, $live['todayKwhForecast']);
        static::assertNotNull($live['timestamp']);

        $place = self::resolver()->findOrCreateArea('stadt-berlin');
        static::assertInstanceOf(Place::class, $place);
        $buckets = static::getContainer()->get(OrientationBucketRepository::class);
        static::assertInstanceOf(OrientationBucketRepository::class, $buckets);
        static::assertCount(1, $buckets->findAllForPlace($place));

        $cached = static::em()
            ->getConnection()
            ->fetchOne('SELECT COUNT(*) FROM region_aggregate WHERE region_key = ?', ['stadt-berlin']);
        static::assertSame(1, (int) $cached);

        $lichtenberg = $this->json('/api/summary?area=bezirk-berlin-lichtenberg');
        static::assertSame(
            ['installedKwp' => 100.0, 'unitCount' => 10, 'addedKwpThisYear' => 50.0, 'addedUnitsThisYear' => 5],
            $lichtenberg['pv'],
        );
        static::assertSame(2, $lichtenberg['charging']['stationCount']);
        static::assertSame(4, $lichtenberg['charging']['addedChargePointsThisYear']);

        $germany = $this->json('/api/summary?area=de');
        static::assertSame(
            ['installedKwp' => 350.0, 'unitCount' => 35, 'addedKwpThisYear' => 175.0, 'addedUnitsThisYear' => 18],
            $germany['pv'],
        );
        static::assertSame(4, $germany['charging']['stationCount']);
        static::assertSame(9, $germany['charging']['chargePointCount']);
        static::assertSame(6, $germany['charging']['fastChargePointCount']);
        static::assertSame(7, $germany['charging']['addedChargePointsThisYear']);
    }

    public function testSegmentsBuildoutPlantsAndChargingStationsForAreas(): void
    {
        $this->regionWorld();

        $segments = $this->json('/api/segments?area=stadt-berlin');
        static::assertSame(150.0, $segments['totalKwp']);
        static::assertSame('household', $segments['usage'][0]['key']);
        static::assertSame(150.0, $segments['usage'][0]['kwp']);

        $buildout = $this->json('/api/buildout?area=stadt-berlin');
        /** @var list<array<string, mixed>> $years */
        $years = $buildout['years'];
        static::assertCount(2, $years);
        static::assertSame(2025, $years[0]['year']);
        static::assertSame(75.0, $years[0]['addedKwp']);
        static::assertSame(2, $years[0]['addedChargePoints']);
        static::assertSame(7, $years[1]['cumulativeChargePoints']);
        static::assertSame(83.0, $years[1]['cumulativeChargingKw']);

        $balcony = $this->json('/api/balcony?area=stadt-berlin');
        static::assertSame(2, $balcony['units']);
        // Fewer than three devices: capacity is hidden, only the count is shown
        static::assertNull($balcony['kwp']);
        static::assertSame(0.1333, $balcony['shareOfUnits']);

        $plants = $this->json('/api/plants?area=bezirk-berlin-lichtenberg');
        /** @var list<array<string, mixed>> $features */
        $features = $plants['features'];
        static::assertCount(2, $features);
        static::assertSame('BER-LICHTENBERG-PV', $features[0]['id']);
        static::assertSame(9, $plants['aggregate']['pv']['units']);
        static::assertSame(70.0, $plants['aggregate']['pv']['kw']);
        static::assertSame(4, $plants['aggregate']['storage']['units']);

        $countryPlants = $this->json('/api/plants?area=de');
        static::assertSame([], $countryPlants['features']);
        static::assertSame(35, $countryPlants['aggregate']['pv']['units']);

        $lichtenbergStations = $this->json('/api/charging-stations?area=bezirk-berlin-lichtenberg');
        static::assertSame('area', $lichtenbergStations['scope']);
        static::assertFalse($lichtenbergStations['truncated']);
        static::assertSame(2, $lichtenbergStations['totalStations']);
        /** @var list<array<string, mixed>> $stationFeatures */
        $stationFeatures = $lichtenbergStations['features'];
        static::assertCount(2, $stationFeatures);
        static::assertSame('BER-2', $stationFeatures[0]['id']);
        static::assertSame('10317', $stationFeatures[0]['properties']['postalCode']);
        static::assertSame('10317', $stationFeatures[1]['properties']['postalCode']);

        $countryStations = $this->json('/api/charging-stations?area=de');
        static::assertSame('area', $countryStations['scope']);
        static::assertSame(4, $countryStations['totalStations']);
        static::assertCount(4, $countryStations['features']);
    }

    private function insertBulkStations(int $count): void
    {
        $connection = self::em()->getConnection();
        $now = new DateTimeImmutable(self::NOW)->format('Y-m-d H:i:s');
        for ($offset = 0; $offset < $count; $offset += 200) {
            $rows = [];
            $params = [];
            $limit = min(200, $count - $offset);
            for ($i = 0; $i < $limit; ++$i) {
                $rows[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                array_push(
                    $params,
                    sprintf('BULK-%05d', $offset + $i),
                    'Bulk GmbH',
                    'Weg 1',
                    '10317',
                    'Berlin',
                    52.5,
                    13.49,
                    11.0,
                    1,
                    '["Type 2"]',
                    'normal',
                    null,
                    $now,
                );
            }
            $connection->executeStatement(
                'INSERT INTO national_charging_station (external_id, operator, street, postal_code, city, latitude, longitude, total_power_kw, charge_point_count, connector_types, type, commissioned_at, imported_at) VALUES '
                    . implode(', ', $rows),
                $params,
            );
        }
    }

    public function testCitySizedRegionReturnsAllStationFeatures(): void
    {
        $this->regionWorld();
        $this->insertBulkStations(1200);

        $collection = $this->json('/api/charging-stations?area=de');
        static::assertSame('area', $collection['scope']);
        static::assertFalse($collection['truncated']);
        static::assertSame(1204, $collection['totalStations']);
        /** @var list<array<string, mixed>> $features */
        $features = $collection['features'];
        static::assertCount(1204, $features);
        static::assertSame('MUC-1', $features[0]['id']);
        static::assertSame(
            ['stationCount' => 1204, 'chargePointCount' => 1209, 'fastChargePointCount' => 6],
            $collection['summary'],
        );

        $summary = $this->json('/api/summary?area=de');
        static::assertSame(1204, $summary['charging']['stationCount']);
        static::assertSame(1209, $summary['charging']['chargePointCount']);
    }

    public function testScenarioUsesBerlinOpenDataConsumptionForTheCity(): void
    {
        $this->regionWorld();
        ConsumptionFixture::mockBerlin(static::getContainer());
        ReferenceYearBuilderTest::mockArchive(500.0);

        $scenario = $this->json('/api/scenario?area=stadt-berlin');
        static::assertSame(2025, $scenario['year']);
        static::assertSame('official', $scenario['consumptionSource']);
        static::assertEqualsWithDelta(2_914_340.0, $scenario['consumptionMwh'], 1.0);
        static::assertSame('berlin-open-data', $scenario['consumptionInfo']['source']);
        static::assertSame('Amtliche Daten', $scenario['consumptionInfo']['qualityLabel']);
        static::assertCount(8760, $scenario['pvPerKwp']);
        static::assertCount(8760, $scenario['consumptionKw']);
        static::assertSame(
            ['pvKwp' => 150.0, 'pvUnits' => 15, 'storageKwh' => 100.0, 'storageUnits' => 10, 'hydroKw' => 0.0],
            $scenario['current'],
        );
    }

    public function testMetaAndSummaryExposeBerlinConsumptionSource(): void
    {
        $this->regionWorld();
        ConsumptionFixture::mockBerlin(static::getContainer());

        $meta = $this->json('/api/meta?area=bezirk-berlin-lichtenberg');
        static::assertSame('berlin-open-data', $meta['assumptions']['consumption']['source']);
        static::assertSame('official', $meta['assumptions']['consumption']['quality']);
        static::assertEqualsWithDelta(620_240.0, $meta['assumptions']['consumption']['annualMwh'], 1.0);
        static::assertContains('consumption', array_column($meta['sources'], 'key'));
        static::assertContains('load-profiles', array_column($meta['sources'], 'key'));

        $summary = $this->json('/api/summary?area=bezirk-berlin-lichtenberg');
        static::assertGreaterThan(0.0, $summary['consumption']['nowKw']);
        static::assertSame('official', $summary['consumption']['quality']);
        static::assertSame('Amtliche Daten', $summary['consumption']['qualityLabel']);
    }

    public function testExtremelyLargeRegionClustersStationFeaturesAndKeepsSummaryFigures(): void
    {
        $this->regionWorld();
        $this->insertBulkStations(8000);

        $collection = $this->json('/api/charging-stations?area=de');
        static::assertSame('area', $collection['scope']);
        static::assertTrue($collection['truncated']);
        static::assertTrue($collection['clustered']);
        static::assertSame(8004, $collection['totalStations']);
        /** @var list<array<string, mixed>> $features */
        $features = $collection['features'];
        static::assertCount(2, $features);
        static::assertSame(8003, $features[0]['properties']['clusterCount']);
        static::assertSame(1, $features[1]['properties']['clusterCount']);
        static::assertSame(
            ['stationCount' => 8004, 'chargePointCount' => 8009, 'fastChargePointCount' => 6],
            $collection['summary'],
        );

        $viewport = $this->json('/api/charging-stations?area=de&bbox=11.5,48.1,11.6,48.2&zoom=15');
        static::assertTrue($viewport['truncated']);
        static::assertFalse($viewport['clustered']);
        /** @var list<array<string, mixed>> $viewportFeatures */
        $viewportFeatures = $viewport['features'];
        static::assertCount(1, $viewportFeatures);
        static::assertSame('MUC-1', $viewportFeatures[0]['id']);

        $clusteredViewport = $this->json('/api/charging-stations?area=de&bbox=13.4,52.4,13.6,52.6&zoom=10');
        static::assertTrue($clusteredViewport['truncated']);
        static::assertTrue($clusteredViewport['clustered']);
        /** @var list<array<string, mixed>> $clusteredViewportFeatures */
        $clusteredViewportFeatures = $clusteredViewport['features'];
        static::assertNotEmpty($clusteredViewportFeatures);
        static::assertGreaterThanOrEqual(8000, $clusteredViewportFeatures[0]['properties']['clusterCount']);

        $summary = $this->json('/api/summary?area=de');
        static::assertSame(8004, $summary['charging']['stationCount']);
        static::assertSame(8009, $summary['charging']['chargePointCount']);
    }
}
