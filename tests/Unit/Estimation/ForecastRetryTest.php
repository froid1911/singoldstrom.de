<?php

declare(strict_types=1);

namespace App\Tests\Unit\Estimation;

use App\Entity\Place;
use App\Estimation\ForecastRetry;
use App\Estimation\OpenMeteoClient;
use App\Estimation\PlaneOfArray;
use App\Estimation\RetryableException;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ForecastRetryTest extends TestCase
{
    public function testZeroRetrySecondsDoesNotSleep(): void
    {
        $clock = new MockClock('2026-12-17 12:00:00 UTC');
        $client = new OpenMeteoClient(new MockHttpClient(new MockResponse('', ['http_code' => 429])));
        $place = new Place('86830', 'Schwabmünchen', 48.18, 10.75, new DateTimeImmutable('2026-12-17 UTC'));

        try {
            ForecastRetry::fetch($client, $clock, 0, $place, ['0/30/1' => new PlaneOfArray(0, 30)]);
            self::fail('Expected RetryableException');
        } catch (RetryableException $exception) {
            self::assertSame(429, $exception->getCode());
        }

        self::assertSame('2026-12-17 12:00:00', $clock->now()->format('Y-m-d H:i:s'));
    }
}
