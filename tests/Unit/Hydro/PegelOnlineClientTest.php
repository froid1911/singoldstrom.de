<?php

declare(strict_types=1);

namespace App\Tests\Unit\Hydro;

use App\Hydro\PegelOnlineClient;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class PegelOnlineClientTest extends TestCase
{
    public function testReadsDischargeStationsNearestFirst(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$urls): JsonMockResponse {
            $urls[] = $url;

            return new JsonMockResponse([
                [
                    'uuid' => 'far',
                    'shortname' => 'FAR',
                    'latitude' => 52.8,
                    'longitude' => 13.8,
                    'water' => ['longname' => 'Spree'],
                    'timeseries' => [['shortname' => 'Q', 'unit' => 'm³/s']],
                ],
                [
                    'uuid' => 'near',
                    'shortname' => 'NEAR',
                    'latitude' => 52.5,
                    'longitude' => 13.4,
                    'water' => ['shortname' => 'HAVEL'],
                    'timeseries' => [['shortname' => 'Q', 'unit' => 'm³/s']],
                ],
                [
                    'uuid' => 'level',
                    'shortname' => 'LEVEL',
                    'latitude' => 52.51,
                    'longitude' => 13.41,
                    'water' => ['longname' => 'Spree'],
                    'timeseries' => [['shortname' => 'W', 'unit' => 'cm']],
                ],
            ]);
        });

        $stations = new PegelOnlineClient($client)->stationsNear(52.5, 13.4, 25);

        static::assertCount(2, $stations);
        static::assertSame('near', $stations[0]->uuid);
        static::assertSame('HAVEL', $stations[0]->river);
        static::assertSame('far', $stations[1]->uuid);
        static::assertStringContainsString('timeseries=Q', $urls[0]);
        static::assertStringContainsString('includeCurrentMeasurement=true', $urls[0]);
        static::assertStringContainsString('radius=25', $urls[0]);
    }

    public function testReadsMeasurementsWithTimeZoneOffsets(): void
    {
        $client = new MockHttpClient(new JsonMockResponse([
            ['timestamp' => '2026-12-17T12:00:00+01:00', 'value' => 8.5],
            ['timestamp' => '2026-12-17T12:15:00+01:00', 'value' => 8.7],
            ['timestamp' => '2026-12-17T12:30:00+01:00', 'value' => null],
        ]));

        $flows = new PegelOnlineClient($client)->measurements(
            'station-uuid',
            new DateTimeImmutable('2026-11-17 00:00 UTC'),
        );

        static::assertSame(
            [
                new DateTimeImmutable('2026-12-17 11:00 UTC')->getTimestamp() => 8.5,
                new DateTimeImmutable('2026-12-17 11:15 UTC')->getTimestamp() => 8.7,
            ],
            $flows,
        );
    }

    public function testRejectsAnEmptyMeasurementSeries(): void
    {
        $client = new MockHttpClient(new JsonMockResponse([]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no valid discharge rows');

        new PegelOnlineClient($client)->measurements('station-uuid', new DateTimeImmutable('2026-11-17 UTC'));
    }

    public function testRejectsANonListStationsResponse(): void
    {
        $client = new MockHttpClient(new JsonMockResponse(['error' => 'down']));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not a list');

        new PegelOnlineClient($client)->stationsNear(52.5, 13.4, 25);
    }
}
