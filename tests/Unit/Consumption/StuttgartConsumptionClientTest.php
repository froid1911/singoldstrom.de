<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\StuttgartConsumptionClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class StuttgartConsumptionClientTest extends TestCase
{
    public function testParsesLatestCityTotalAndIgnoresMunicipalBuildings(): void
    {
        $csv = (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/stuttgart.csv');
        $row = new StuttgartConsumptionClient(new MockHttpClient([new MockResponse(
            $csv,
        )]), 'https://example.test/stuttgart.csv')->fetch();

        static::assertNotNull($row);
        static::assertSame(2022, $row['year']);
        static::assertSame(3_266_600.0, $row['annualMwh']);
    }

    public function testMalformedHeaderReturnsNullAndHttpErrorThrows(): void
    {
        $client = new StuttgartConsumptionClient(new MockHttpClient([new MockResponse(
            "Jahr;foo\n2024;1",
        )]), 'https://example.test/stuttgart.csv');
        static::assertNull($client->fetch());

        $failing = new StuttgartConsumptionClient(new MockHttpClient([new MockResponse('', [
            'http_code' => 503,
        ])]), 'https://example.test/stuttgart.csv');
        $this->expectException(RuntimeException::class);
        $failing->fetch();
    }
}
