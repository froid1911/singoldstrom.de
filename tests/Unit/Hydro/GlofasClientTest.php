<?php

declare(strict_types=1);

namespace App\Tests\Unit\Hydro;

use App\Hydro\GlofasClient;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class GlofasClientTest extends TestCase
{
    public function testReadsDailyDischargeAndSendsTheRequestedInterval(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$urls): JsonMockResponse {
            $urls[] = $url;

            return new JsonMockResponse([
                'daily' => [
                    'time' => ['2026-12-16', '2026-12-17', '2026-12-18'],
                    'river_discharge' => [0.7, 0.9, null],
                ],
            ]);
        });

        $daily = new GlofasClient($client)->daily(
            48.18,
            10.76,
            new DateTimeImmutable('2025-12-17 UTC'),
            new DateTimeImmutable('2026-12-17 UTC'),
        );

        static::assertSame(['2026-12-16' => 0.7, '2026-12-17' => 0.9], $daily);
        static::assertStringContainsString('daily=river_discharge', $urls[0]);
        static::assertStringContainsString('start_date=2025-12-17', $urls[0]);
        static::assertStringContainsString('end_date=2026-12-17', $urls[0]);
        static::assertStringContainsString('timezone=GMT', $urls[0]);
    }

    public function testRejectsAResponseWithoutDailyRows(): void
    {
        $client = new MockHttpClient(new JsonMockResponse(['daily' => ['time' => [], 'river_discharge' => []]]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no valid daily rows');

        new GlofasClient($client)->daily(
            48.18,
            10.76,
            new DateTimeImmutable('2026-12-16 UTC'),
            new DateTimeImmutable('2026-12-17 UTC'),
        );
    }
}
