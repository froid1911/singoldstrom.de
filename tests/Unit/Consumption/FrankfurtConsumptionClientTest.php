<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\FrankfurtConsumptionClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FrankfurtConsumptionClientTest extends TestCase
{
    public function testParsesLatestYear(): void
    {
        $csv = (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/frankfurt.csv');
        $row = new FrankfurtConsumptionClient(new MockHttpClient([new MockResponse(
            $csv,
        )]), 'https://example.test/frankfurt')->fetch();

        static::assertNotNull($row);
        static::assertSame(2024, $row['year']);
        static::assertSame(6_427_689.0, $row['annualMwh']);
        static::assertSame(890_984.0, $row['householdsMwh']);
        static::assertSame(5_536_705.0, $row['commercialMwh']);
    }

    public function testRejectsMalformedHeaderAndHttpErrors(): void
    {
        $client = new FrankfurtConsumptionClient(new MockHttpClient([new MockResponse(
            "Jahr;foo\n2024;1",
        )]), 'https://example.test/frankfurt');
        static::assertNull($client->fetch());

        $failing = new FrankfurtConsumptionClient(new MockHttpClient([new MockResponse('', [
            'http_code' => 503,
        ])]), 'https://example.test/frankfurt');
        $this->expectException(RuntimeException::class);
        $failing->fetch();
    }
}
