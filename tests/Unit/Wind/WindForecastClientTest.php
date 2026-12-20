<?php

declare(strict_types=1);

namespace App\Tests\Unit\Wind;

use App\Wind\WindForecastClient;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class WindForecastClientTest extends TestCase
{
    public function testReadsHourlyWindSpeedsInMetersPerSecond(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$urls): JsonMockResponse {
            $urls[] = $url;

            return new JsonMockResponse([
                'hourly' => [
                    'time' => ['2026-12-17T10:00', '2026-12-17T11:00', '2026-12-17T12:00'],
                    'wind_speed_100m' => [6.5, -2, null],
                ],
            ]);
        });

        $series = new WindForecastClient($client)->forecast(48.18, 10.76);

        static::assertSame(
            [
                new DateTimeImmutable('2026-12-17 10:00 UTC')->getTimestamp() => 6.5,
                new DateTimeImmutable('2026-12-17 11:00 UTC')->getTimestamp() => 0.0,
            ],
            $series,
        );
        static::assertStringContainsString('hourly=wind_speed_100m', $urls[0]);
        static::assertStringContainsString('wind_speed_unit=ms', $urls[0]);
        static::assertStringContainsString('timezone=GMT', $urls[0]);
    }

    public function testRejectsAResponseWithoutWindValues(): void
    {
        $client = new MockHttpClient(new JsonMockResponse(['hourly' => ['time' => [], 'wind_speed_100m' => []]]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no valid wind values');

        new WindForecastClient($client)->forecast(48.18, 10.76);
    }
}
