<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use App\Import\ChargingImporter;
use App\Map\TileProxy;
use App\Tests\Functional\EstimationTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ChargingApiTest extends EstimationTestCase
{
    private static function importCharging(): void
    {
        $importer = static::getContainer()->get(ChargingImporter::class);
        static::assertInstanceOf(ChargingImporter::class, $importer);
        $importer->import(
            json_decode(
                (string) file_get_contents(__DIR__ . '/../../Fixtures/charging/charging-schwabmuenchen.json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            ),
            self::defaultPlace(),
        );
    }

    public function testGeoJson(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        self::importCharging();

        $client->request('GET', '/api/charging-stations');
        static::assertResponseIsSuccessful();
        static::assertResponseHeaderSame('Content-Type', 'application/geo+json');
        $data = json_decode((string) $client->getResponse()->getContent(), true);

        static::assertSame('FeatureCollection', $data['type']);
        static::assertCount(4, $data['features']);
        $first = $data['features'][0];
        // Ordered by power: the fast charger comes first
        static::assertSame('900002', $first['id']);
        static::assertSame([10.7651, 48.1895], $first['geometry']['coordinates']);
        static::assertSame('fast', $first['properties']['type']);
        static::assertSame(['DC Kupplung Combo', 'DC CHAdeMO'], $first['properties']['connectors']);
    }

    public function testSummaryAndBuildoutContainCharging(): void
    {
        static::mockTime(self::NOW);
        $client = static::createClient();
        $client->disableReboot();
        self::importMastrFixture();
        self::importCharging();

        $client->request('GET', '/api/summary');
        $charging = json_decode((string) $client->getResponse()->getContent(), true)['charging'];
        static::assertSame(4, $charging['stationCount']);
        static::assertSame(9, $charging['chargePointCount']);
        static::assertSame(4, $charging['fastChargePointCount']);
        static::assertSame(677.0, $charging['totalPowerKw']);
        static::assertSame(0, $charging['addedChargePointsThisYear']);

        $client->request('GET', '/api/buildout');
        $years = array_column(json_decode((string) $client->getResponse()->getContent(), true)['years'], null, 'year');
        static::assertSame(22.0, $years[2019]['addedChargingKw']);
        static::assertSame(77.0, $years[2022]['cumulativeChargingKw']);
        static::assertSame(677.0, $years[2026]['cumulativeChargingKw']);
        static::assertSame(9, $years[2026]['cumulativeChargePoints']);
        static::assertSame(4, $years[2024]['addedChargePoints']);
    }

    public function testTileEndpoint(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $dir = sys_get_temp_dir() . '/tiles-' . uniqid();
        static::getContainer()->set(
            TileProxy::class,
            new TileProxy(
                new MockHttpClient(new MockResponse('PNG')),
                'https://tiles.example/{z}/{x}/{y}.png',
                'Test',
                $dir,
                48.1789,
                10.7578,
                8.0,
            ),
        );
        [$x, $y] = TileProxy::tile(48.1789, 10.7578, 15);

        $client->request('GET', sprintf('/tiles/15/%d/%d.png', $x, $y));
        static::assertResponseIsSuccessful();
        static::assertResponseHeaderSame('Content-Type', 'image/png');
        static::assertStringContainsString(
            'max-age=604800',
            (string) $client->getResponse()->headers->get('Cache-Control'),
        );

        $client->request('GET', '/tiles/15/1/1.png');
        static::assertResponseStatusCodeSame(404);
    }

    public function testTileEndpointReportsUpstreamFailure(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        static::getContainer()->set(TileProxy::class, new TileProxy(new MockHttpClient(new MockResponse('', [
            'http_code' => 500,
        ])), 'https://tiles.example/{z}/{x}/{y}.png', 'Test', sys_get_temp_dir() . '/tiles-' . uniqid(), 48.1789, 10.7578, 8.0));
        [$x, $y] = TileProxy::tile(48.1789, 10.7578, 15);

        $client->request('GET', sprintf('/tiles/15/%d/%d.png', $x, $y));
        static::assertResponseStatusCodeSame(502);
    }
}
