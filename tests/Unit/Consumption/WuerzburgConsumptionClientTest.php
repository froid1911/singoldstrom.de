<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\WuerzburgConsumptionClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WuerzburgConsumptionClientTest extends TestCase
{
    public function testFetchesAndAggregatesLatestYear(): void
    {
        $urls = [];
        $fixture = json_decode(
            (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/wuerzburg-wuerzburg.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $client = new WuerzburgConsumptionClient(new MockHttpClient(static function (string $method, string $url) use (
            &$urls,
            $fixture,
        ): JsonMockResponse {
            $urls[] = $url;

            return new JsonMockResponse($fixture);
        }), 'https://example.test/wuerzburg/records');
        $row = $client->fetch('Würzburg');

        static::assertNotNull($row);
        static::assertCount(1, $urls);
        static::assertStringContainsString('ort%3D%22W%C3%BCrzburg%22', $urls[0]);
        static::assertSame(2022, $row['year']);
        static::assertSame(134_151.0, $row['householdsMwh']);
        static::assertSame(447_978.7, $row['commercialMwh']);
        static::assertSame(7_317.6, $row['municipalMwh']);
    }

    public function testInvalidJsonThrows(): void
    {
        $client = new WuerzburgConsumptionClient(new MockHttpClient([new MockResponse(
            'not json',
        )]), 'https://example.test/wuerzburg/records');
        $this->expectException(RuntimeException::class);
        $client->fetch('Würzburg');
    }

    public function testEmptyResultsReturnNull(): void
    {
        $client = new WuerzburgConsumptionClient(
            new MockHttpClient([new JsonMockResponse(['results' => []])]),
            'https://example.test/wuerzburg/records',
        );
        static::assertNull($client->fetch('Unbekannt'));
    }
}
