<?php

declare(strict_types=1);

namespace App\Tests\Functional\Place;

use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Estimation\IrradianceUpdater;
use App\Import\ChargingImporter;
use App\Import\MastrImporter;
use App\Place\GeocodingFailed;
use App\Place\PlaceResolver;
use App\Place\PlzGeocoder;
use App\Repository\ImportRunRepository;
use App\Repository\PlaceRepository;
use App\Tests\Functional\Api\ApiTestCase;
use App\Tests\Functional\EvShare\EvShareUpdaterTest;
use App\Tests\Support\ConsumptionFixture;
use App\Tests\Support\FakePlzGeocoder;
use DateTimeImmutable;
use Override;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

/**
 * Postal code lookup and place-scoped API requests: default place stays Schwabmünchen, other places get their own
 * data; Berlin 10317 is the reference example.
 */
final class PlaceApiTest extends ApiTestCase
{
    private FakePlzGeocoder $geocoder;

    private function berlinWorld(): void
    {
        static::mockTime(self::NOW);
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->geocoder = new FakePlzGeocoder();
        static::getContainer()->set(PlzGeocoder::class, $this->geocoder);
        self::importMastrFixture();
        self::mockOpenMeteo();
        $updater = static::getContainer()->get(IrradianceUpdater::class);
        static::assertInstanceOf(IrradianceUpdater::class, $updater);
        $updater->update(self::defaultPlace());
    }

    #[Override]
    protected function world(bool $withEstimates = true): void
    {
        $this->berlinWorld();
    }

    /**
     * @return array<array-key, mixed>
     */
    private function json(string $url, int $expectedStatus = 200): array
    {
        $this->client->request('GET', $url);
        static::assertSame($expectedStatus, $this->client->getResponse()->getStatusCode(), $url);

        /** @var array<array-key, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function fixture(string $relative): array
    {
        $payload = json_decode(
            (string) file_get_contents(__DIR__ . '/../../Fixtures/' . $relative),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        static::assertIsArray($payload);

        return $payload;
    }

    private static function resolver(): PlaceResolver
    {
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);

        return $resolver;
    }

    private static function places(): PlaceRepository
    {
        $places = static::getContainer()->get(PlaceRepository::class);
        static::assertInstanceOf(PlaceRepository::class, $places);

        return $places;
    }

    public function testQuickPicksComeFromConfiguredRegions(): void
    {
        $this->berlinWorld();
        $data = $this->json('/api/places/quick-picks');
        static::assertIsArray($data['picks']);
        /** @var list<array{key: string, name: string}> $picks */
        $picks = $data['picks'];
        static::assertSame('de', $picks[0]['key']);
        static::assertSame('Deutschland', $picks[0]['name']);
        static::assertContains('stadt-hamburg', array_column($picks, 'key'));
        static::assertContains('stadt-dresden', array_column($picks, 'key'));
    }

    public function testDefaultPlaceIsSchwabmuenchen(): void
    {
        $this->berlinWorld();

        $places = $this->json('/api/places');
        static::assertCount(1, $places['places']);
        static::assertSame('86830', $places['places'][0]['plz']);
        static::assertSame('Schwabmünchen', $places['places'][0]['name']);
        static::assertTrue($places['places'][0]['isDefault']);

        $meta = $this->json('/api/meta');
        static::assertSame('86830', $meta['place']['plz']);
        static::assertSame('Schwabmünchen', $meta['place']['name']);
        static::assertSame('Bayern', $meta['place']['state']);
        static::assertIsArray($meta['assumptions']['consumption']);
        static::assertSame(48.1789, $meta['assumptions']['location']['latitude']);
    }

    public function testPostalCodeLookupCreatesPlaceOnceAndCachesIt(): void
    {
        $this->berlinWorld();

        $berlin = $this->json('/api/places/10317');
        static::assertSame('10317', $berlin['plz']);
        static::assertSame('Berlin', $berlin['name']);
        static::assertSame('Berlin', $berlin['displayName']);
        static::assertNull($berlin['district']);
        static::assertSame('Berlin', $berlin['state']);
        static::assertFalse($berlin['isDefault']);
        static::assertFalse($berlin['dataAvailable']);
        static::assertSame(52.4979, $berlin['latitude']);
        static::assertSame(13.4908, $berlin['longitude']);
        // The bundled PLZ directory answers immediately, Nominatim is not asked
        static::assertSame([], $this->geocoder->calls);

        // Second lookup is answered from the place table, no second geocoder call
        $again = $this->json('/api/places/10317');
        static::assertSame('Berlin', $again['name']);
        static::assertSame([], $this->geocoder->calls);

        $places = $this->json('/api/places');
        static::assertCount(2, $places['places']);
        static::assertSame('86830', $places['places'][0]['plz']);
        static::assertSame('10317', $places['places'][1]['plz']);
    }

    public function testInvalidPostalCodeReturnsBadRequest(): void
    {
        $this->berlinWorld();

        $short = $this->json('/api/places/1234', 400);
        static::assertArrayHasKey('error', $short);
        $letters = $this->json('/api/places/abcde', 400);
        static::assertArrayHasKey('error', $letters);
        $query = $this->json('/api/summary?plz=1031', 400);
        static::assertArrayHasKey('error', $query);
        static::assertSame([], $this->geocoder->calls);
    }

    public function testUnknownPostalCodeReturnsNotFound(): void
    {
        $this->berlinWorld();

        $response = $this->json('/api/places/99999', 404);
        static::assertStringContainsString('99999', (string) $response['error']);
        static::assertSame([], $this->geocoder->calls);
        $query = $this->json('/api/summary?plz=99999', 404);
        static::assertArrayHasKey('error', $query);
        static::assertSame([], $this->geocoder->calls);
    }

    public function testUnknownPostalCodeNeverCallsTheLiveGeocoder(): void
    {
        $this->berlinWorld();
        $this->geocoder->failure = new GeocodingFailed('Nominatim ist nicht erreichbar');

        $response = $this->json('/api/places/99997', 404);
        static::assertStringContainsString('99997', (string) $response['error']);
        static::assertSame([], $this->geocoder->calls);
    }

    public function testAreaLookupDoesNotUseAPostalCodePlace(): void
    {
        $this->berlinWorld();

        $response = $this->json('/api/areas/86830', 404);
        static::assertArrayHasKey('error', $response);
        $place = self::places()->findByPlz('86830');
        static::assertInstanceOf(Place::class, $place);
        static::assertNull($place->regionKey);
        static::assertNull(self::resolver()->findOrCreateArea('86830'));
    }

    public function testPlaceFallbackDoesNotReuseAnotherPlacesImportRun(): void
    {
        $this->berlinWorld();
        $now = new DateTimeImmutable(self::NOW);
        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $defaultRun = new ImportRun(ImportType::MASTR, $now, self::defaultPlace());
        $defaultRun->succeed(1, $now);
        $runs->save($defaultRun);

        $berlin = self::resolver()->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $berlin);
        static::assertNull($runs->findLatestForPlace(ImportType::MASTR, $berlin));
        static::assertNull($runs->findLatestSuccessfulForPlace(ImportType::MASTR, $berlin));

        $berlinRun = new ImportRun(ImportType::MASTR, $now, $berlin);
        $berlinRun->succeed(2, $now);
        $runs->save($berlinRun);
        static::assertSame($berlinRun, $runs->findLatestForPlace(ImportType::MASTR, $berlin));
        static::assertSame($berlinRun, $runs->findLatestSuccessfulForPlace(ImportType::MASTR, $berlin));
    }

    public function testUnknownPlaceShowsConfiguredConsumptionData(): void
    {
        $this->berlinWorld();
        EvShareUpdaterTest::mockKba([new JsonMockResponse(['features' => []])]);

        $summary = $this->json('/api/summary?plz=10317');
        static::assertSame(0.0, $summary['pv']['installedKwp']);
        static::assertSame(0, $summary['pv']['unitCount']);
        static::assertGreaterThan(0.0, $summary['consumption']['nowKw']);
        static::assertSame('configured', $summary['consumption']['quality']);
        static::assertNull($summary['consumption']['shareNow']);
        static::assertFalse($summary['dataStatus']['stale']);

        $meta = $this->json('/api/meta?plz=10317');
        static::assertSame('10317', $meta['place']['plz']);
        static::assertSame('Berlin', $meta['place']['name']);
        static::assertSame('Berlin', $meta['place']['displayName']);
        static::assertSame('configured', $meta['assumptions']['consumption']['quality']);
        static::assertEqualsWithDelta(5000.0, $meta['assumptions']['consumption']['annualMwh'], 0.01);
        static::assertSame(52.4979, $meta['assumptions']['location']['latitude']);
        $sourceKeys = array_column($meta['sources'], 'key');
        static::assertContains('consumption', $sourceKeys);
        static::assertContains('mastr', $sourceKeys);
        static::assertContains('geonames', $sourceKeys);

        // No reference year and no electric car share when KBA has no municipality for the point
        static::assertSame(['years' => []], $this->json('/api/review?plz=10317'));
        $scenario = $this->json('/api/scenario?plz=10317', 503);
        static::assertArrayHasKey('error', $scenario);
        $evShare = $this->json('/api/ev-share?plz=10317');
        static::assertSame([], $evShare['series']);
        static::assertNull($evShare['primaryAgs']);
    }

    public function testEstimateFallbackForUnconfiguredPlace(): void
    {
        $this->berlinWorld();
        EvShareUpdaterTest::mockKba([
            new JsonMockResponse(['features' => [['attributes' => ['AGS' => '09162000', 'Gemeinde' => 'München']]]]),
        ]);
        ConsumptionFixture::clearCache(static::getContainer());

        $summary = $this->json('/api/summary?plz=80331');
        static::assertGreaterThan(0.0, $summary['consumption']['nowKw']);
        static::assertSame('estimate', $summary['consumption']['source']);
        static::assertSame('estimated', $summary['consumption']['quality']);
        static::assertSame('Schätzung', $summary['consumption']['qualityLabel']);

        $meta = $this->json('/api/meta?plz=80331');
        static::assertSame('estimate', $meta['assumptions']['consumption']['source']);
        static::assertSame(1_505_036, $meta['assumptions']['consumption']['population']);
        static::assertEqualsWithDelta(7_525_180.0, $meta['assumptions']['consumption']['annualMwh'], 1.0);
        $keys = array_column($meta['sources'], 'key');
        static::assertContains('consumption', $keys);
        static::assertContains('population', $keys);
    }

    public function testBerlinImportKeepsSchwabmuenchenUntouched(): void
    {
        $this->berlinWorld();
        $defaultBefore = $this->json('/api/summary');

        $berlin = self::resolver()->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $berlin);
        $importer = static::getContainer()->get(MastrImporter::class);
        static::assertInstanceOf(MastrImporter::class, $importer);
        $run = $importer->import(self::fixture('mastr/mastr-berlin.json'), $berlin);
        static::assertSame('success', $run->status->value, (string) $run->message);

        $summary = $this->json('/api/summary?plz=10317');
        static::assertGreaterThan(0, $summary['pv']['unitCount']);
        static::assertGreaterThan(0.0, $summary['pv']['installedKwp']);
        static::assertGreaterThan(0.0, $summary['consumption']['nowKw']);
        static::assertFalse($summary['dataStatus']['stale']);

        $segments = $this->json('/api/segments?plz=10317');
        static::assertGreaterThan(0.0, (float) $summary['pv']['installedKwp']);
        static::assertGreaterThan(0.0, (float) $segments['totalKwp']);
        $buildout = $this->json('/api/buildout?plz=10317');
        static::assertNotSame([], $buildout['years']);
        $meta = $this->json('/api/meta?plz=10317');
        static::assertSame('success', $meta['imports']['mastr']['lastStatus']);

        // Schwabmünchen is unchanged
        $defaultAfter = $this->json('/api/summary');
        static::assertSame($defaultBefore['pv'], $defaultAfter['pv']);
        static::assertSame($defaultBefore['charging'], $defaultAfter['charging']);

        // Charging stations are place-scoped as well
        $berlin = self::resolver()->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $berlin);
        $charging = static::getContainer()->get(ChargingImporter::class);
        static::assertInstanceOf(ChargingImporter::class, $charging);
        $chargingRun = $charging->import(self::fixture('charging/charging-berlin.json'), $berlin);
        static::assertSame('success', $chargingRun->status->value, (string) $chargingRun->message);
        $berlinStations = $this->json('/api/charging-stations?plz=10317');
        static::assertCount(3, $berlinStations['features']);
        static::assertSame('Berlin', $berlinStations['features'][0]['properties']['city']);
        $defaultStations = $this->json('/api/charging-stations');
        static::assertNotSame($berlinStations['features'][0]['id'], $defaultStations['features'][0]['id']);
    }

    public function testCronEstimatesAreStoredPerPlace(): void
    {
        $this->berlinWorld();
        $berlin = self::resolver()->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $berlin);
        $importer = static::getContainer()->get(MastrImporter::class);
        static::assertInstanceOf(MastrImporter::class, $importer);
        $importer->import(self::fixture('mastr/mastr-berlin.json'), $berlin);

        $updater = static::getContainer()->get(IrradianceUpdater::class);
        static::assertInstanceOf(IrradianceUpdater::class, $updater);
        $run = $updater->update($berlin);
        static::assertSame('success', $run->status->value, (string) $run->message);

        $generation = $this->json('/api/generation?plz=10317');
        static::assertNotSame([], $generation['points']);
        static::assertGreaterThan(0.0, $generation['totals']['kwh']);

        // The default place keeps the estimates of its own run
        $default = $this->json('/api/generation');
        static::assertNotSame([], $default['points']);
    }

    public function testImportPayloadForAnotherPlaceIsRejected(): void
    {
        $this->berlinWorld();
        $importer = static::getContainer()->get(MastrImporter::class);
        static::assertInstanceOf(MastrImporter::class, $importer);
        $run = $importer->import(self::fixture('mastr/mastr-berlin.json'), self::defaultPlace(), true);
        static::assertSame('failed', $run->status->value);
        static::assertStringContainsString('10317', (string) $run->message);
    }

    public function testInternalPlacesEndpointRequiresTokenAndListsPlaces(): void
    {
        $this->berlinWorld();
        self::resolver()->findOrCreate('10317');

        $this->client->request('GET', '/api/internal/places');
        static::assertResponseStatusCodeSame(401);

        $this->client->request('GET', '/api/internal/places', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);
        static::assertResponseIsSuccessful();
        /** @var array{places: list<array<string, mixed>>} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertCount(2, $data['places']);
        static::assertSame('86830', $data['places'][0]['plz']);
        static::assertSame('09772200', $data['places'][0]['municipalityKey']);
        static::assertSame('10317', $data['places'][1]['plz']);
        static::assertNull($data['places'][1]['municipalityKey']);
        static::assertSame(['10317'], $data['places'][1]['postalCodes']);
        static::assertSame(52.4979, $data['places'][1]['latitude']);
    }
}
