<?php

declare(strict_types=1);

namespace App\Tests\Functional\Germany;

use App\Charging\ChargingStationRecord;
use App\Entity\ImportRun;
use App\Entity\NationalChargingStation;
use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Entity\PlaceAggregate;
use App\Enum\ChargingType;
use App\Enum\ImportType;
use App\Place\PlaceRefresher;
use App\Place\PlaceResolver;
use App\Place\PlzGeocoder;
use App\Repository\GenerationEstimateRepository;
use App\Repository\ImportRunRepository;
use App\Repository\OrientationBucketRepository;
use App\Tests\Functional\Api\ApiTestCase;
use App\Tests\Functional\EvShare\EvShareUpdaterTest;
use App\Tests\Functional\Scenario\ReferenceYearBuilderTest;
use App\Tests\Support\FakePlzGeocoder;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * A place without own imported units uses the nationwide per-postal-code aggregate and refreshes its irradiance
 * estimates lazily on first visit (Berlin 10317).
 */
final class GermanyApiTest extends ApiTestCase
{
    private FakePlzGeocoder $geocoder;

    private function berlinWorld(?MockHttpClient $forecast = null): void
    {
        static::mockTime(self::NOW);
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->geocoder = new FakePlzGeocoder();
        static::getContainer()->set(PlzGeocoder::class, $this->geocoder);
        self::mockOpenMeteo(forecast: $forecast);
        self::importMastrFixture();

        $em = self::em();
        $now = new DateTimeImmutable(self::NOW);
        $place = self::resolver()->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $place);
        $mastrRun = new ImportRun(ImportType::MASTR, $now);
        $mastrRun->succeed(8165, $now, '8165 postal code aggregates');
        $em->persist($mastrRun);
        $chargingRun = new ImportRun(ImportType::CHARGING, $now);
        $chargingRun->succeed(120042, $now, '120042 charging stations');
        $em->persist($chargingRun);
        $em->persist(new PlaceAggregate('10317', self::aggregate(), $now));
        foreach (self::stations() as $record) {
            $em->persist(new NationalChargingStation($record, $now));
        }
        $em->flush();
        $refresher = static::getContainer()->get(PlaceRefresher::class);
        static::assertInstanceOf(PlaceRefresher::class, $refresher);
        $refresher->ensure($place);
    }

    #[Override]
    protected function world(bool $withEstimates = true): void
    {
        $this->berlinWorld();
    }

    /**
     * @return array<string, mixed>
     */
    private static function aggregate(): array
    {
        return [
            'pv' => [
                'operating' => ['kwp' => 100.0, 'units' => 10, 'fallbackKwp' => 25.0],
                'operatingByYear' => [
                    '2025' => ['kwp' => 60.0, 'units' => 6],
                    '2026' => ['kwp' => 40.0, 'units' => 4],
                ],
                'buildout' => [
                    '2024' => ['addedKwp' => 30.0, 'addedUnits' => 3, 'removedKwp' => 0.0, 'removedUnits' => 0],
                    '2025' => ['addedKwp' => 60.0, 'addedUnits' => 6, 'removedKwp' => 10.0, 'removedUnits' => 1],
                    '2026' => ['addedKwp' => 40.0, 'addedUnits' => 4, 'removedKwp' => 0.0, 'removedUnits' => 0],
                ],
                'usage' => [
                    'household' => ['kwp' => 70.0, 'units' => 7],
                    'commercial' => ['kwp' => 30.0, 'units' => 3],
                ],
                'location' => [
                    'building' => ['kwp' => 80.0, 'units' => 8],
                    'balcony' => ['kwp' => 20.0, 'units' => 2],
                ],
                'balcony' => [
                    'operating' => ['units' => 2, 'kwp' => 20.0],
                    'byYear' => [
                        '2024' => ['added' => 4, 'kwp' => 8.0],
                        '2025' => ['added' => 1, 'kwp' => 2.0],
                        '2026' => ['added' => 3, 'kwp' => 10.0],
                    ],
                    'operatingByYear' => ['2024' => 1, '2025' => 1, '2026' => 1],
                ],
                'buckets' => [
                    ['azimuthDeg' => 0, 'tiltDeg' => 30, 'factor' => 1.0, 'totalKwp' => 80.0, 'unitCount' => 8],
                    ['azimuthDeg' => -90, 'tiltDeg' => 30, 'factor' => 1.0, 'totalKwp' => 20.0, 'unitCount' => 2],
                ],
            ],
            'storage' => [
                'operating' => ['kwh' => 100.0, 'kw' => 50.0, 'units' => 5],
                'operatingByYear' => [
                    '2025' => ['kwh' => 60.0, 'units' => 3],
                    '2026' => ['kwh' => 40.0, 'units' => 2],
                ],
                'buildout' => [
                    '2025' => ['addedKwh' => 60.0, 'addedUnits' => 3, 'removedKwh' => 0.0, 'removedUnits' => 0],
                    '2026' => ['addedKwh' => 40.0, 'addedUnits' => 2, 'removedKwh' => 0.0, 'removedUnits' => 0],
                ],
            ],
            'hydro' => ['operating' => ['kw' => 10.0, 'units' => 1]],
            'points' => [
                [
                    'id' => 'SEE-BERLIN-GROUND',
                    'kind' => 'pv-ground',
                    'latitude' => 52.5,
                    'longitude' => 13.49,
                    'kw' => 30.0,
                    'kwh' => null,
                    'commissioned' => '2025-05',
                    'name' => null,
                    'municipal' => false,
                ],
                [
                    'id' => 'SEE-BERLIN-ROOF',
                    'kind' => 'pv-roof',
                    'latitude' => 52.501,
                    'longitude' => 13.491,
                    'kw' => 20.0,
                    'kwh' => null,
                    'commissioned' => '2026-02',
                    'name' => 'Solar GmbH',
                    'municipal' => false,
                ],
                [
                    'id' => 'SPS-BERLIN',
                    'kind' => 'storage',
                    'latitude' => 52.502,
                    'longitude' => 13.492,
                    'kw' => 10.0,
                    'kwh' => 20.0,
                    'commissioned' => '2025-01',
                    'name' => 'Speicher AG',
                    'municipal' => false,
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
                'FAR-1',
                'Weit Weg GmbH',
                'Dorfstraße 1',
                '16356',
                'Ahrensfelde',
                52.6,
                13.6,
                11.0,
                1,
                ['Type 2'],
                ChargingType::Normal,
                null,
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

    public function testSummaryComesFromAggregateAndRefreshesLiveData(): void
    {
        $this->berlinWorld();

        $summary = $this->json('/api/summary?plz=10317');
        static::assertSame([], $summary['dataStatus']['problems']);

        /** @var array<string, mixed> $pv */
        $pv = $summary['pv'];
        static::assertSame(100.0, $pv['installedKwp']);
        static::assertSame(10, $pv['unitCount']);
        static::assertSame(40.0, $pv['addedKwpThisYear']);
        static::assertSame(4, $pv['addedUnitsThisYear']);

        /** @var array<string, mixed> $storage */
        $storage = $summary['storage'];
        static::assertSame(100.0, $storage['capacityKwh']);
        static::assertSame(5, $storage['unitCount']);
        static::assertSame(40.0, $storage['addedKwhThisYear']);
        static::assertSame(2, $storage['addedUnitsThisYear']);

        /** @var array<string, mixed> $charging */
        $charging = $summary['charging'];
        static::assertSame(2, $charging['stationCount']);
        static::assertSame(6, $charging['chargePointCount']);
        static::assertSame(4, $charging['fastChargePointCount']);
        static::assertSame(72.0, $charging['totalPowerKw']);

        /** @var array<string, mixed> $live */
        $live = $summary['live'];
        static::assertGreaterThan(0.0, $live['todayKwhForecast']);
        static::assertNotNull($live['timestamp']);
        static::assertSame(2026, $summary['year']);

        // The visit materialized the orientation buckets and built the estimates
        $buckets = static::getContainer()->get(OrientationBucketRepository::class);
        static::assertInstanceOf(OrientationBucketRepository::class, $buckets);
        $place = self::resolver()->findByPlz('10317');
        static::assertInstanceOf(Place::class, $place);
        $rows = $buckets->findAllForPlace($place);
        static::assertCount(2, $rows);
        static::assertInstanceOf(OrientationBucket::class, $rows[0]);
        $estimates = static::getContainer()->get(GenerationEstimateRepository::class);
        static::assertInstanceOf(GenerationEstimateRepository::class, $estimates);
        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $irradiance = $runs->findLatestSuccessful(ImportType::IRRADIANCE, $place);
        static::assertNotNull($irradiance);
        static::assertGreaterThan(0, $irradiance->rowCount);
    }

    public function testLatestStateReadsTheFinishedRunWithoutIdentityMap(): void
    {
        $this->berlinWorld();
        $this->json('/api/summary?plz=10317');
        $place = self::resolver()->findByPlz('10317');
        static::assertInstanceOf(Place::class, $place);
        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);

        $state = $runs->latestState(ImportType::IRRADIANCE, $place);
        static::assertNotNull($state);
        static::assertSame('success', $state['status']);
        static::assertGreaterThan(0, $state['rowCount']);
        static::assertNotNull($state['finishedAt']);
        static::assertNull($runs->latestState(ImportType::EV_SHARE, $place));
    }

    public function testSecondVisitDoesNotRefreshAgain(): void
    {
        $this->berlinWorld();
        $this->json('/api/summary?plz=10317');

        $place = self::resolver()->findByPlz('10317');
        static::assertInstanceOf(Place::class, $place);
        $before = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $before);
        $runsBefore = count($before->findBy(['place' => $place]));

        $this->json('/api/summary?plz=10317');
        $after = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $after);
        static::assertCount($runsBefore, $after->findBy(['place' => $place]));
    }

    public function testVisitorRefreshFetchesOnlyTheForecastWithinTheWaitOfOtherVisitors(): void
    {
        /** @var list<float> $budgets */
        $budgets = [];
        $fixture = (string) file_get_contents(__DIR__ . '/../../Fixtures/open-meteo/gti.json');
        $this->berlinWorld(new MockHttpClient(static function (string $method, string $url, array $options) use (
            &$budgets,
            $fixture,
        ): MockResponse {
            $budgets[] = is_numeric($options['max_duration'] ?? null) ? (float) $options['max_duration'] : 0.0;

            return new MockResponse($fixture);
        }));
        $this->json('/api/summary?plz=10317');
        // Half an hour later the data is stale and the next visitor refreshes it under the place lock
        static::mockTime('2026-12-17 11:30:00 UTC');
        $budgets = [];

        $this->client->request('POST', '/api/places/10317/refresh');
        static::assertResponseIsSuccessful();

        // Other visitors wait 12 s for the run: every forecast request must end before that
        static::assertNotEmpty($budgets);
        foreach ($budgets as $budget) {
            static::assertGreaterThan(0.0, $budget);
            static::assertLessThanOrEqual(8.0, $budget);
        }
        // Satellite correction and auxiliary updates are left to the cron, outside the visitors' wait
        $place = self::resolver()->findByPlz('10317');
        static::assertInstanceOf(Place::class, $place);
        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $latest = $runs->findLatest(ImportType::IRRADIANCE, $place);
        static::assertNotNull($latest);
        static::assertStringStartsWith('2026-12-17 11:30', $latest->startedAt->format('Y-m-d H:i'));
        static::assertStringContainsString('auxiliary updates deferred', (string) $latest->message);
    }

    public function testVisitorRefreshesStopWhenTheHourlyBudgetIsUsedUp(): void
    {
        $requests = 0;
        $fixture = (string) file_get_contents(__DIR__ . '/../../Fixtures/open-meteo/gti.json');
        $this->berlinWorld(new MockHttpClient(static function () use (&$requests, $fixture): MockResponse {
            ++$requests;

            return new MockResponse($fixture);
        }));
        static::mockTime('2026-12-17 11:30:00 UTC');
        // Someone opened postal code after postal code: the budget of this hour is gone
        $budget = static::getContainer()->get(\App\Place\RefreshBudget::class);
        static::assertInstanceOf(\App\Place\RefreshBudget::class, $budget);
        while ($budget->take()) {
            // use it up
        }
        $requests = 0;

        $this->client->request('POST', '/api/places/10317/refresh');

        static::assertResponseIsSuccessful();
        static::assertSame(0, $requests);
        $place = self::resolver()->findByPlz('10317');
        static::assertInstanceOf(Place::class, $place);
        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $latest = $runs->findLatest(ImportType::IRRADIANCE, $place);
        static::assertNotNull($latest);
        static::assertSame('2026-12-17 11:00', $latest->startedAt->format('Y-m-d H:i'));
    }

    public function testSegmentsBuildoutAndBalconyFromAggregate(): void
    {
        $this->berlinWorld();

        $segments = $this->json('/api/segments?plz=10317');
        static::assertSame(100.0, $segments['totalKwp']);
        /** @var list<array<string, mixed>> $usage */
        $usage = $segments['usage'];
        static::assertSame('household', $usage[0]['key']);
        static::assertSame(70.0, $usage[0]['kwp']);
        static::assertSame(30.0, $usage[1]['kwp']);
        /** @var list<array<string, mixed>> $location */
        $location = $segments['location'];
        static::assertSame('building', $location[0]['key']);
        static::assertSame(80.0, $location[0]['kwp']);

        $buildout = $this->json('/api/buildout?plz=10317');
        /** @var list<array<string, mixed>> $years */
        $years = $buildout['years'];
        static::assertCount(3, $years);
        static::assertSame(2024, $years[0]['year']);
        static::assertSame(30.0, $years[0]['addedKwp']);
        static::assertSame(30.0, $years[0]['cumulativeKwp']);
        static::assertSame(3, $years[0]['cumulativeUnits']);
        static::assertSame(2025, $years[1]['year']);
        static::assertSame(60.0, $years[1]['addedKwp']);
        static::assertSame(80.0, $years[1]['cumulativeKwp']);
        static::assertSame(8, $years[1]['cumulativeUnits']);
        static::assertSame(60.0, $years[1]['addedStorageKwh']);
        static::assertSame(2026, $years[2]['year']);
        static::assertSame(120.0, $years[2]['cumulativeKwp']);
        static::assertSame(12, $years[2]['cumulativeUnits']);
        static::assertSame(100.0, $years[2]['cumulativeStorageKwh']);
        static::assertSame(50.0, $years[2]['addedChargingKw']);
        static::assertSame(72.0, $years[2]['cumulativeChargingKw']);
        static::assertSame(4, $years[2]['addedChargePoints']);
        static::assertSame(6, $years[2]['cumulativeChargePoints']);

        $balcony = $this->json('/api/balcony?plz=10317');
        static::assertSame(2, $balcony['units']);
        // 2025 is hidden with a single device and one of the two operating devices comes from that year
        static::assertNull($balcony['kwp']);
        static::assertSame(3, $balcony['addedThisYear']);
        static::assertSame(0.2, $balcony['shareOfUnits']);
        /** @var list<array<string, mixed>> $byYear */
        $byYear = $balcony['byYear'];
        static::assertSame(2024, $byYear[0]['year']);
        static::assertSame(8.0, $byYear[0]['addedKwp']);
        static::assertSame(2025, $byYear[1]['year']);
        static::assertNull($byYear[1]['addedKwp']);
        static::assertSame(2026, $byYear[2]['year']);
        static::assertSame(10.0, $byYear[2]['addedKwp']);
    }

    public function testChargingStationsComeFromNationalRegisterWithinRadius(): void
    {
        $this->berlinWorld();

        $collection = $this->json('/api/charging-stations?plz=10317');
        /** @var array{latitude: float, longitude: float} $center */
        $center = $collection['center'];
        static::assertSame(52.4979, $center['latitude']);
        static::assertSame(13.4908, $center['longitude']);
        static::assertSame(5.0, $collection['radiusKm']);
        /** @var list<array<string, mixed>> $features */
        $features = $collection['features'];
        static::assertCount(2, $features);
        static::assertSame('BER-2', $features[0]['id']);
        /** @var array<string, mixed> $properties */
        $properties = $features[0]['properties'];
        static::assertSame('Lade GmbH', $properties['operator']);
        static::assertSame(50.0, $properties['powerKw']);
        static::assertSame('fast', $properties['type']);
        static::assertSame(['CCS'], $properties['connectors']);
        static::assertSame('2026-03-01', $properties['commissionedAt']);
    }

    public function testPlantMapUsesAggregatePointsAndRemainder(): void
    {
        $this->berlinWorld();

        $plants = $this->json('/api/plants?plz=10317');
        static::assertSame('FeatureCollection', $plants['type']);
        /** @var array{latitude: float, longitude: float} $center */
        $center = $plants['center'];
        static::assertSame(52.4979, $center['latitude']);
        static::assertSame(13.4908, $center['longitude']);
        /** @var list<array<string, mixed>> $features */
        $features = $plants['features'];
        static::assertCount(3, $features);
        static::assertSame('SEE-BERLIN-GROUND', $features[0]['id']);
        /** @var array<string, mixed> $ground */
        $ground = $features[0]['properties'];
        static::assertSame(30.0, $ground['kw']);
        static::assertSame('pv-ground', $ground['kind']);
        /** @var array<string, mixed> $storage */
        $storage = $features[2]['properties'];
        static::assertSame(20.0, $storage['kwh']);
        static::assertSame('Speicher AG', $storage['name']);

        /** @var array<string, mixed> $aggregate */
        $aggregate = $plants['aggregate'];
        /** @var array<string, mixed> $pv */
        $pv = $aggregate['pv'];
        static::assertSame(8, $pv['units']);
        static::assertSame(50.0, $pv['kw']);
        /** @var array<string, mixed> $storageAggregate */
        $storageAggregate = $aggregate['storage'];
        static::assertSame(4, $storageAggregate['units']);
        static::assertSame(40.0, $storageAggregate['kw']);
        static::assertSame(80.0, $storageAggregate['kwh']);
        /** @var array<string, mixed> $hydro */
        $hydro = $aggregate['hydro'];
        static::assertSame(1, $hydro['units']);
        static::assertSame(10.0, $hydro['kw']);
    }

    public function testMetaShowsNationwideImportsAndFallbackShare(): void
    {
        $this->berlinWorld();

        $meta = $this->json('/api/meta?plz=10317');
        /** @var array<string, mixed> $place */
        $place = $meta['place'];
        static::assertSame('10317', $place['plz']);
        static::assertSame('Berlin', $place['name']);
        /** @var array<string, mixed> $sources */
        $sources = $meta['sources'];
        static::assertNotEmpty($sources);
        /** @var array<string, mixed> $assumptions */
        $assumptions = $meta['assumptions'];
        static::assertSame(0.25, $assumptions['fallbackShare']);
        /** @var array<string, mixed> $location */
        $location = $assumptions['location'];
        static::assertSame(52.4979, $location['latitude']);
        /** @var array<string, mixed> $configuredConsumption */
        $configuredConsumption = $assumptions['consumption'];
        static::assertSame('configured', $configuredConsumption['quality']);
        static::assertEqualsWithDelta(5000.0, $configuredConsumption['annualMwh'], 0.01);
        /** @var array<string, mixed> $imports */
        $imports = $meta['imports'];
        /** @var array<string, mixed> $mastr */
        $mastr = $imports['mastr'];
        static::assertSame('success', $mastr['lastStatus']);
        static::assertNotNull($mastr['lastSuccessAt']);
        /** @var array<string, mixed> $charging */
        $charging = $imports['charging'];
        static::assertSame('success', $charging['lastStatus']);
    }

    public function testRemainingEndpointsWorkForAggregatePlaces(): void
    {
        $this->berlinWorld();
        ReferenceYearBuilderTest::mockArchive(500.0);
        EvShareUpdaterTest::mockKba([
            new JsonMockResponse(['features' => [['attributes' => ['AGS' => '11000000', 'Gemeinde' => 'Berlin']]]]),
            new JsonMockResponse([
                'features' => [
                    ['attributes' => [
                        'AGS' => '11000000',
                        'Gemeinde' => 'Berlin',
                        'Berichtszeitpunkt' => '2026.10',
                        'Pkw_Elektro_Anteil' => 7.6,
                    ]],
                    ['attributes' => [
                        'AGS' => '11000000',
                        'Gemeinde' => 'Berlin',
                        'Berichtszeitpunkt' => '2026.07',
                        'Pkw_Elektro_Anteil' => 7.3,
                    ]],
                ],
            ]),
        ]);

        $generation = $this->json('/api/generation?plz=10317');
        static::assertNotEmpty($generation);

        foreach ([
            '/api/best-times?plz=10317',
            '/api/market?plz=10317',
            '/api/heat-pump?plz=10317',
            '/api/status?plz=10317',
            '/api/records?plz=10317',
            '/api/review?plz=10317',
        ] as $url) {
            $this->json($url);
        }
        $evShare = $this->json('/api/ev-share?plz=10317');
        static::assertSame('11000000', $evShare['primaryAgs']);
        static::assertSame('Berlin', $evShare['series'][0]['name']);
        static::assertSame(
            [['period' => '2026-07', 'share' => 7.3], ['period' => '2026-10', 'share' => 7.6]],
            $evShare['series'][0]['points'],
        );
        $municipal = $this->json('/api/municipal?plz=10317');
        static::assertSame([], $municipal['units']);

        $scenario = $this->json('/api/scenario?plz=10317');
        static::assertSame(2025, $scenario['year']);
        static::assertSame('configured', $scenario['consumptionSource']);
        static::assertEqualsWithDelta(5000.0, $scenario['consumptionMwh'], 0.01);
        static::assertCount(8760, $scenario['pvPerKwp']);
        static::assertEqualsWithDelta(5_000_000, array_sum($scenario['consumptionKw']), 5000);
        static::assertSame(
            ['pvKwp' => 100.0, 'pvUnits' => 10, 'storageKwh' => 100.0, 'storageUnits' => 5, 'hydroKw' => 0.0],
            $scenario['current'],
        );
        // The second request uses the cached place reference without touching the archive.
        $this->json('/api/scenario?plz=10317');

        foreach (['zubau', 'nutzungsbereiche', 'tagesertraege'] as $name) {
            $this->client->request('GET', '/api/data/' . $name . '.csv?plz=10317');
            static::assertResponseIsSuccessful();
            static::assertStringContainsString(
                'text/csv',
                (string) $this->client->getResponse()->headers->get('Content-Type'),
            );
        }
    }
}
