<?php

declare(strict_types=1);

namespace App\Tests\Unit\Charging;

use App\Charging\ChargingDownloader;
use App\Charging\ChargingStationRecord;
use App\Mastr\InvalidRecordException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ChargingDownloaderTest extends TestCase
{
    private const string PAGE = 'https://www.bundesnetzagentur.de/DE/E-Mobilitaet/start.html';

    public function testLocatesRelativeCsvLink(): void
    {
        $html = '<a href="/SharedDocs/Downloads/DE/Ladesaeulenregister_BNetzA_2026-12-01.csv?__blob=publicationFile&amp;v=3">CSV</a>';
        $downloader = new ChargingDownloader(new MockHttpClient(new MockResponse($html)), self::PAGE);

        static::assertSame(
            'https://www.bundesnetzagentur.de/SharedDocs/Downloads/DE/Ladesaeulenregister_BNetzA_2026-12-01.csv?__blob=publicationFile&v=3',
            $downloader->locateCsvUrl(),
        );
    }

    public function testFailsWithoutLink(): void
    {
        $downloader = new ChargingDownloader(new MockHttpClient(new MockResponse('<p>nichts</p>')), self::PAGE);

        $this->expectException(RuntimeException::class);
        $downloader->locateCsvUrl();
    }

    public function testDownloads(): void
    {
        $target = sys_get_temp_dir() . '/lsr-' . uniqid() . '.csv';
        new ChargingDownloader(new MockHttpClient(new MockResponse('a;b')), self::PAGE)->download(
            'https://example.org/x.csv',
            $target,
        );

        static::assertSame('a;b', file_get_contents($target));
        unlink($target);
    }

    public function testRecordRequiresCoordinates(): void
    {
        $this->expectException(InvalidRecordException::class);
        ChargingStationRecord::fromArray(['externalId' => 'x']);
    }

    public function testRecordRoundTrip(): void
    {
        $record = ChargingStationRecord::fromArray([
            'externalId' => 'x',
            'latitude' => 48.1,
            'longitude' => 10.7,
            'connectorTypes' => ['AC Typ 2 Steckdose', 5],
            'type' => 'fast',
        ]);

        static::assertSame(['AC Typ 2 Steckdose'], $record->connectorTypes);
        static::assertSame(1, $record->chargePointCount);
        static::assertSame($record->toArray(), ChargingStationRecord::fromArray($record->toArray())->toArray());
    }
}
