<?php

declare(strict_types=1);

namespace App\Tests\Unit\Place;

use App\Place\GeocodingFailed;
use App\Place\NominatimPlzGeocoder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class NominatimPlzGeocoderTest extends TestCase
{
    public function testResolvesBerlinToItsDistrictAndState(): void
    {
        $captured = ['url' => '', 'headers' => ''];
        $client = new MockHttpClient(static function (string $_method, string $url, array $options) use (
            &$captured,
        ): JsonMockResponse {
            $captured = [
                'url' => $url,
                'headers' => $options['normalized_headers']['user-agent'][0] ?? '',
            ];

            return new JsonMockResponse([
                [
                    'lat' => '52.4979352',
                    'lon' => '13.4907325',
                    'name' => '10317',
                    'address' => [
                        'postcode' => '10317',
                        'suburb' => 'Rummelsburg',
                        'borough' => 'Lichtenberg',
                        'city' => 'Berlin',
                        'ISO3166-2-lvl4' => 'DE-BE',
                        'country_code' => 'de',
                    ],
                ],
            ]);
        });

        $place = new NominatimPlzGeocoder($client, 'Singoldstrom/1.0 (+https://singoldstrom.de)')->geocode('10317');

        static::assertNotNull($place);
        static::assertSame('Berlin', $place->name);
        static::assertSame('Lichtenberg', $place->district);
        static::assertSame('Berlin', $place->state);
        static::assertSame(52.4979352, $place->latitude);
        static::assertSame(13.4907325, $place->longitude);
        static::assertStringContainsString('nominatim.openstreetmap.org/search?', $captured['url']);
        static::assertStringContainsString('postalcode=10317', $captured['url']);
        static::assertStringContainsString('country=Germany', $captured['url']);
        static::assertStringContainsString('format=jsonv2', $captured['url']);
        static::assertStringContainsString('addressdetails=1', $captured['url']);
        static::assertStringContainsString('Singoldstrom/1.0', $captured['headers']);
    }

    public function testResolvesTownWithState(): void
    {
        $client = new MockHttpClient(static fn(): JsonMockResponse => new JsonMockResponse([
            [
                'lat' => '48.1955989',
                'lon' => '10.7281793',
                'name' => '86830',
                'address' => [
                    'postcode' => '86830',
                    'town' => 'Schwabmünchen',
                    'county' => 'Landkreis Augsburg',
                    'state' => 'Bayern',
                ],
            ],
        ]));

        $place = new NominatimPlzGeocoder($client, 'Singoldstrom/1.0')->geocode('86830');

        static::assertNotNull($place);
        static::assertSame('Schwabmünchen', $place->name);
        static::assertNull($place->district);
        static::assertSame('Bayern', $place->state);
    }

    public function testUnknownPostalCodeReturnsNull(): void
    {
        $client = new MockHttpClient(static fn(): JsonMockResponse => new JsonMockResponse([]));

        static::assertNull(new NominatimPlzGeocoder($client, 'Singoldstrom/1.0')->geocode('00000'));
    }

    public function testNotFoundStatusReturnsNull(): void
    {
        $client = new MockHttpClient(static fn(): MockResponse => new MockResponse('', ['http_code' => 404]));

        static::assertNull(new NominatimPlzGeocoder($client, 'Singoldstrom/1.0')->geocode('99999'));
    }

    public function testServerErrorThrows(): void
    {
        $client = new MockHttpClient(static fn(): MockResponse => new MockResponse('', ['http_code' => 500]));

        $this->expectException(GeocodingFailed::class);
        new NominatimPlzGeocoder($client, 'Singoldstrom/1.0')->geocode('10317');
    }

    public function testInvalidCoordinatesAreIgnored(): void
    {
        $client = new MockHttpClient(static fn(): JsonMockResponse => new JsonMockResponse([
            ['lat' => 'north', 'lon' => '13.4', 'address' => ['city' => 'Berlin']],
        ]));

        static::assertNull(new NominatimPlzGeocoder($client, 'Singoldstrom/1.0')->geocode('10317'));
    }

    public function testFailedLookupsAreCached(): void
    {
        $calls = 0;
        $client = new MockHttpClient(static function () use (&$calls): JsonMockResponse {
            ++$calls;

            return new JsonMockResponse([]);
        });
        $geocoder = new NominatimPlzGeocoder(
            $client,
            'Singoldstrom/1.0',
            new ArrayAdapter(),
            new MockClock('2026-12-17 12:00:00 UTC'),
        );

        static::assertNull($geocoder->geocode('00000'));
        static::assertNull($geocoder->geocode('00000'));
        static::assertSame(1, $calls);
    }

    public function testRateLimitsLiveRequests(): void
    {
        $client = new MockHttpClient(static fn(): JsonMockResponse => new JsonMockResponse([
            [
                'lat' => '52.4979352',
                'lon' => '13.4907325',
                'name' => '10317',
                'address' => ['postcode' => '10317', 'city' => 'Berlin'],
            ],
        ]));
        $geocoder = new NominatimPlzGeocoder(
            $client,
            'Singoldstrom/1.0',
            new ArrayAdapter(),
            new MockClock('2026-12-17 12:00:00 UTC'),
        );

        static::assertNotNull($geocoder->geocode('10317'));
        $this->expectException(GeocodingFailed::class);
        $geocoder->geocode('86830');
    }

    public function testMissingMunicipalityNameIsIgnored(): void
    {
        $client = new MockHttpClient(static fn(): JsonMockResponse => new JsonMockResponse([
            ['lat' => '52.5', 'lon' => '13.4', 'name' => '10317', 'address' => ['postcode' => '10317']],
        ]));

        static::assertNull(new NominatimPlzGeocoder($client, 'Singoldstrom/1.0')->geocode('10317'));
    }
}
