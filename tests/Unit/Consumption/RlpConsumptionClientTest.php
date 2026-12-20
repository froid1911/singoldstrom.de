<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\RlpConsumptionClient;
use App\Consumption\RlpConsumptionParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RlpConsumptionClientTest extends TestCase
{
    public function testFetchesAndParsesLatestSectorYear(): void
    {
        $urls = [];
        $csv = (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/rlp-mainz.csv');
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$urls, $csv): MockResponse {
            $urls[] = $url;

            return new MockResponse($csv);
        });

        $row = new RlpConsumptionClient($client, 'https://example.test/rlp/{code}')->fetch('0731500000');

        static::assertNotNull($row);
        static::assertCount(1, $urls);
        static::assertStringEndsWith('/0731500000', $urls[0]);
        static::assertSame(2023, $row['year']);
        static::assertSame('real', $row['status']);
        static::assertSame('Mainz', $row['name']);
        static::assertEqualsWithDelta(251_013.0, $row['householdsMwh'], 1.0);
        static::assertEqualsWithDelta(1_017_215.1, $row['commercialMwh'], 1.0);
        static::assertEqualsWithDelta(52_063.5, $row['municipalMwh'], 1.0);
        static::assertEqualsWithDelta(1_320_291.6, $row['annualMwh'], 1.0);
    }

    public function testCalculatedAndMissingRowsAreDistinguished(): void
    {
        $csv = <<<'CSV'
            "Gemeindeschlüssel";"Typ";"Name";"Jahr";"Status Datengrundlage";"Haushalte Menge [kWh]";"Gewerbe / Handel / Dienstleistungen Menge [kWh]";"Wirtschaft Menge [kWh]";"Kommunen Menge [kWh]"
            "0714300000";"Landkreis";"Westerwaldkreis";2023;berechnet;1000;2000;3000;4000
            CSV;

        $row = RlpConsumptionParser::parse($csv, '0714300000');
        static::assertNotNull($row);
        static::assertSame('berechnet', $row['status']);
        static::assertEqualsWithDelta(10.0, $row['annualMwh'], 0.01);
        static::assertNull(RlpConsumptionParser::parse($csv, '0714300001'));
    }

    public function testRejectsInvalidCodeAndHttpErrors(): void
    {
        $client = new RlpConsumptionClient(new MockHttpClient(), 'https://example.test/rlp/{code}');
        try {
            $client->fetch('123');
            static::fail('Expected invalid region code exception.');
        } catch (InvalidArgumentException) {
            static::addToAssertionCount(1);
        }

        $failing = new RlpConsumptionClient(new MockHttpClient(new MockResponse('', [
            'http_code' => 503,
        ])), 'https://example.test/rlp/{code}');
        $this->expectException(RuntimeException::class);
        $failing->fetch('0731500000');
    }
}
