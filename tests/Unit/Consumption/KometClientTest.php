<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\KometClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class KometClientTest extends TestCase
{
    public function testParsesLatestElectricityRows(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$urls): JsonMockResponse {
            $urls[] = $url;

            return new JsonMockResponse(json_decode(
                (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/komet.json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            ));
        });

        $rows = new KometClient($client, 'https://example.test/komet/all')->fetch();

        static::assertCount(1, $urls);
        static::assertStringContainsString('format=jsondata', $urls[0]);
        static::assertArrayHasKey('03241001', $rows);
        $hannover = $rows['03241001'];
        static::assertSame(2024, $hannover['year']);
        static::assertStringContainsString('Hannover', $hannover['name']);
        static::assertGreaterThan(2_000_000.0, $hannover['annualMwh']);
        static::assertGreaterThan(0.0, $hannover['householdsMwh']);
        static::assertGreaterThan(0.0, $hannover['commercialMwh']);
        static::assertArrayHasKey('01062006', $rows);
        static::assertSame(2023, $rows['01062006']['year']);
        static::assertGreaterThan(0.0, $rows['01062006']['annualMwh']);
    }

    public function testErrorsAreRaised(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 503]));
        $this->expectException(RuntimeException::class);
        new KometClient($client, 'https://example.test/komet/all')->fetch();
    }
}
