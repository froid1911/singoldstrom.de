<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\BerlinWfsClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class BerlinWfsClientTest extends TestCase
{
    public function testFetchesAndParsesDistrictsAndPostalCodes(): void
    {
        $queries = [];
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$queries): JsonMockResponse {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $queries[] = $query;
            $layer = (string) ($query['typeNames'] ?? '');
            $fixture = match ($layer) {
                'ua_stromverbrauch:b_verbrauchstrombez' => 'berlin-bezirke-totals.json',
                'ua_stromverbrauch:verbrauchstrombez_detail' => 'berlin-bezirke-details.json',
                'ua_stromverbrauch:c_verbrauchstromplz' => 'berlin-plz-totals.json',
                'ua_stromverbrauch:verbrauchstromplz_detail' => 'berlin-plz-details.json',
                default => null,
            };
            self::assertNotNull($fixture, $layer);

            return new JsonMockResponse(json_decode(
                (string) file_get_contents(__DIR__ . '/../../Fixtures/consumption/' . $fixture),
                true,
                flags: JSON_THROW_ON_ERROR,
            ));
        });

        $data = new BerlinWfsClient($client, 'https://example.test/berlin-wfs')->fetch();

        static::assertCount(4, $queries);
        static::assertSame(
            'plz,aktuellstes_jahr,j2012g,j2013g,j2014g,j2015g,j2016g,j2017g,j2018g,j2019g,j2020g,j2021g,j2022g,j2023g,j2024g,j2025g',
            $queries[2]['propertyName'] ?? null,
        );
        static::assertCount(2, $data['bezirke']);
        static::assertCount(2, $data['plz']);
        $lichtenberg = $data['bezirke'][0];
        static::assertSame('Lichtenberg', $lichtenberg['key']);
        static::assertSame(2025, $lichtenberg['dataYear']);
        static::assertEqualsWithDelta(620_240.0, $lichtenberg['annualMwh'], 1.0);
        static::assertEqualsWithDelta(
            $lichtenberg['annualMwh'],
            $lichtenberg['householdsMwh'] + $lichtenberg['commercialMwh'],
            0.2,
        );
        $plz = $data['plz'][0];
        static::assertSame('10317', $plz['key']);
        static::assertEqualsWithDelta(69_960.0, $plz['annualMwh'], 1.0);
        static::assertGreaterThan(0.0, $plz['householdsMwh']);
        static::assertGreaterThan($plz['householdsMwh'], $plz['commercialMwh']);
    }

    public function testWfsErrorBecomesRuntimeException(): void
    {
        $client = new MockHttpClient(new MockResponse('broken', ['http_code' => 502]));
        $this->expectException(RuntimeException::class);
        new BerlinWfsClient($client, 'https://example.test/berlin-wfs')->fetch();
    }
}
