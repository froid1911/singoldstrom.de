<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\HamburgEnergyBalanceClient;
use App\Consumption\HamburgEnergyBalanceParser;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HamburgEnergyBalanceClientTest extends TestCase
{
    public function testParsesElectricityTotalAndHouseholdShare(): void
    {
        $xlsx = (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/hamburg-energy-balance.xlsx');
        $row = new HamburgEnergyBalanceClient(new MockHttpClient([new MockResponse(
            $xlsx,
        )]), 'https://example.test/hamburg.xlsx')->fetch();

        static::assertNotNull($row);
        static::assertSame(2024, $row['year']);
        static::assertSame(10_107_457.2, $row['annualMwh']);
        static::assertSame(3_032_091.2, $row['householdsMwh']);
        static::assertSame(7_075_366.0, $row['commercialMwh']);
    }

    public function testInvalidArchiveAndHttpErrorThrow(): void
    {
        $client = new HamburgEnergyBalanceClient(new MockHttpClient([new MockResponse(
            'not an xlsx',
        )]), 'https://example.test/hamburg.xlsx');
        $this->expectException(RuntimeException::class);
        $client->fetch();
    }

    public function testInvalidXmlThrows(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'hamburg-test-');
        static::assertIsString($path);
        file_put_contents($path, 'not a zip');
        try {
            $this->expectException(RuntimeException::class);
            HamburgEnergyBalanceParser::parse($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
