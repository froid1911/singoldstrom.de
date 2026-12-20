<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Entity\ImportRun;
use App\Entity\OrientationBucket;
use App\Entity\PlaceAggregate;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Import\NationalChargingNdjsonImporter;
use App\Place\PlaceResolver;
use App\Place\RegionAggregateStore;
use App\Repository\ImportRunRepository;
use App\Repository\NationalChargingStationRepository;
use App\Repository\OrientationBucketRepository;
use App\Repository\PlaceAggregateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Nationwide imports: per-postal-code MaStR aggregates (NDJSON, chunked, gzip) and the national charging register.
 */
final class GermanyImportTest extends WebTestCase
{
    private static function post(
        KernelBrowser $client,
        string $path,
        string $content,
        bool $gzip = false,
        string $query = '',
        bool $auth = true,
    ): void {
        $server = ['CONTENT_TYPE' => str_contains($path, 'charging') ? 'application/json' : 'application/x-ndjson'];
        $server += match ($auth) {
            true => ['HTTP_AUTHORIZATION' => 'Bearer test-import-token'],
            false => [],
        };
        $server += match ($gzip) {
            true => ['HTTP_CONTENT_ENCODING' => 'gzip'],
            false => [],
        };
        $url = match ($path) {
            'mastr-germany' => '/api/internal/source/mastr/sync?mode=aggregate'
                . ('' === $query ? '' : '&' . ltrim($query, '?')),
            'charging-germany' => '/api/internal/source/charging/sync?scope=germany',
            default => '/api/internal/source/' . $path . '/sync' . $query,
        };
        $client->request('POST', $url, server: $server, content: $content);
    }

    private static function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    /**
     * @return array<string, mixed>
     */
    private static function aggregate(string $kind): array
    {
        return [
            'pv' => [
                'operating' => ['kwp' => 42.5, 'units' => 3, 'fallbackKwp' => 1.5],
                'operatingByYear' => ['2026' => ['kwp' => 42.5, 'units' => 3]],
                'buildout' => ['2026' => [
                    'addedKwp' => 42.5,
                    'addedUnits' => 3,
                    'removedKwp' => 0,
                    'removedUnits' => 0,
                ]],
                'usage' => ['household' => ['kwp' => 42.5, 'units' => 3]],
                'location' => ['building' => ['kwp' => 42.5, 'units' => 3]],
                'balcony' => ['operating' => ['units' => 0, 'kwp' => 0.0], 'byYear' => [], 'operatingByYear' => []],
                'buckets' => [],
            ],
            'storage' => [
                'operating' => ['kwh' => 0.0, 'kw' => 0.0, 'units' => 0],
                'operatingByYear' => [],
                'buildout' => [],
            ],
            'hydro' => ['operating' => ['kw' => 0.0, 'units' => 0]],
            'points' => [],
            'marker' => $kind,
        ];
    }

    private static function ndjson(array $lines): string
    {
        return (
            implode("\n", array_map(static fn(mixed $line): string => json_encode($line, JSON_THROW_ON_ERROR), $lines))
            . "\n"
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function station(string $externalId, float $latitude, float $longitude, float $power = 22.0): array
    {
        return [
            'externalId' => $externalId,
            'operator' => 'Test GmbH',
            'street' => 'Teststraße 1',
            'postalCode' => '10317',
            'city' => 'Berlin',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'totalPowerKw' => $power,
            'chargePointCount' => 2,
            'connectorTypes' => ['Type 2'],
            'type' => 'normal',
            'commissionedAt' => '2025-05-01',
        ];
    }

    public function testMastrGermanyMailsAndClearsDerivedDataWhenAMiddleChunkFails(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $first = self::ndjson([
            ['meta' => ['generatedAt' => '2026-12-17T10:00:00+00:00']],
            ['plz' => '10317', 'data' => self::aggregate('berlin')],
        ]);
        self::post($client, 'mastr-germany', $first, query: '?chunk=0&chunks=3&total=3');
        static::assertResponseIsSuccessful();
        // An area page opened between the chunks caches figures built from the partial snapshot
        $regions = static::getContainer()->get(RegionAggregateStore::class);
        static::assertInstanceOf(RegionAggregateStore::class, $regions);
        $regions->save('de', ['marker' => 'partial']);
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);
        $areaPlace = $resolver->findOrCreateArea('de');
        static::assertNotNull($areaPlace);
        $em = self::em();
        $em->persist(new OrientationBucket($areaPlace, 0, 30, 1.0, 10.0, 1));
        $em->flush();

        self::post(
            $client,
            'mastr-germany',
            self::ndjson([['plz' => 'kaputt', 'data' => []]]),
            query: '?chunk=1&chunks=3',
        );

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('failed', $body['status']);
        // The workflow stops after a failed chunk, so the last chunk never arrives: mail now, drop partial caches
        static::assertEmailCount(1);
        static::assertNull($regions->find('de'));
        $em->clear();
        $buckets = static::getContainer()->get(OrientationBucketRepository::class);
        static::assertInstanceOf(OrientationBucketRepository::class, $buckets);
        static::assertSame([], $buckets->findAllForPlace($areaPlace));
    }

    public function testMastrGermanyImportInChunksWithGzip(): void
    {
        $client = static::createClient();
        $first = self::ndjson([
            ['meta' => ['generatedAt' => '2026-12-17T10:00:00+00:00']],
            ['plz' => '01067', 'data' => self::aggregate('dresden')],
            ['plz' => '10317', 'data' => self::aggregate('berlin')],
        ]);
        self::post($client, 'mastr-germany', (string) gzencode($first), gzip: true, query: '?chunk=0&chunks=2&total=3');
        static::assertResponseIsSuccessful();
        $regions = static::getContainer()->get(RegionAggregateStore::class);
        static::assertInstanceOf(RegionAggregateStore::class, $regions);
        $regions->save('de', ['marker' => 'partial']);
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);
        $areaPlace = $resolver->findOrCreateArea('de');
        static::assertNotNull($areaPlace);
        $em = self::em();
        $em->persist(new OrientationBucket($areaPlace, 0, 30, 1.0, 10.0, 1));
        $em->flush();
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('success', $body['status']);
        static::assertSame('chunk 1/2', $body['message']);

        $second = self::ndjson([
            ['plz' => '80331', 'data' => self::aggregate('munich')],
        ]);
        self::post($client, 'mastr-germany', $second, query: '?chunk=1&chunks=2&total=3');
        static::assertResponseIsSuccessful();
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame(3, $body['rowCount']);
        static::assertNull($regions->find('de'));
        $em->clear();
        $buckets = static::getContainer()->get(OrientationBucketRepository::class);
        static::assertInstanceOf(OrientationBucketRepository::class, $buckets);
        static::assertSame([], $buckets->findAllForPlace($areaPlace));

        $aggregates = static::getContainer()->get(PlaceAggregateRepository::class);
        static::assertInstanceOf(PlaceAggregateRepository::class, $aggregates);
        static::assertSame(3, $aggregates->count([]));
        $dresden = $aggregates->findByPlz('01067');
        static::assertInstanceOf(PlaceAggregate::class, $dresden);
        static::assertSame('dresden', $dresden->data['marker']);
        static::assertNotNull($aggregates->findByPlz('80331'));

        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $run = $runs->findLatest(ImportType::MASTR);
        static::assertInstanceOf(ImportRun::class, $run);
        static::assertSame(ImportStatus::Success, $run->status);
        static::assertSame(3, $run->rowCount);
        static::assertNull($run->place);

        // A new snapshot replaces the previous rows
        $replace = self::ndjson([
            ['meta' => ['generatedAt' => '2026-12-17T10:00:00+00:00']],
            ['plz' => '20095', 'data' => self::aggregate('hamburg')],
        ]);
        self::post($client, 'mastr-germany', $replace);
        static::assertResponseIsSuccessful();
        static::assertSame(1, $aggregates->count([]));
        static::assertNotNull($aggregates->findByPlz('20095'));
        static::assertNull($aggregates->findByPlz('10317'));
    }

    public function testMastrGermanyImportInvalidatesAggregateBucketsOnly(): void
    {
        $client = static::createClient();
        $em = self::em();
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);
        $default = $resolver->defaultPlace();
        $place = $resolver->findOrCreate('01067');
        static::assertNotNull($place);
        $em->persist(new OrientationBucket($default, 0, 30, 1.0, 100.0, 1));
        $em->persist(new OrientationBucket($place, 0, 30, 1.0, 50.0, 1));
        $em->flush();

        $snapshot = self::ndjson([
            ['meta' => ['generatedAt' => '2026-12-17T10:00:00+00:00']],
            ['plz' => '01067', 'data' => self::aggregate('dresden')],
        ]);
        self::post($client, 'mastr-germany', $snapshot);
        static::assertResponseIsSuccessful();

        $buckets = static::getContainer()->get(OrientationBucketRepository::class);
        static::assertInstanceOf(OrientationBucketRepository::class, $buckets);
        $em->clear();
        static::assertCount(1, $buckets->findAllForPlace($default));
        static::assertCount(0, $buckets->findAllForPlace($place));
    }

    public function testMastrGermanyRejectsInvalidRequests(): void
    {
        $client = static::createClient();
        self::post($client, 'mastr-germany', '{"plz":"10317"}', auth: false);
        static::assertResponseStatusCodeSame(401);

        self::post($client, 'mastr-germany', '');
        static::assertResponseStatusCodeSame(422);

        self::post($client, 'mastr-germany', "no-json\n");
        static::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('failed', $body['status']);

        self::post($client, 'mastr-germany', self::ndjson([['plz' => '1234', 'data' => self::aggregate('x')]]));
        static::assertResponseStatusCodeSame(422);

        self::post(
            $client,
            'mastr-germany',
            self::ndjson([['plz' => '10317', 'data' => []]]),
            query: '?chunk=2&chunks=2',
        );
        static::assertResponseStatusCodeSame(422);

        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $run = $runs->findLatest(ImportType::MASTR);
        static::assertInstanceOf(ImportRun::class, $run);
        static::assertSame(ImportStatus::Failed, $run->status);
    }

    public function testChargingGermanyImportInChunksAndRadiusQuery(): void
    {
        $client = static::createClient();
        $chunk0 = json_encode([
            'meta' => ['chunk' => 0, 'chunks' => 2, 'total' => 3],
            'stations' => [
                self::station('NEAR-1', 48.179, 10.757, 22.0),
                self::station('FAR-1', 48.3, 11.0, 11.0),
            ],
        ], JSON_THROW_ON_ERROR);
        self::post($client, 'charging-germany', (string) gzencode($chunk0), gzip: true);
        static::assertResponseIsSuccessful();

        $chunk1 = json_encode([
            'meta' => ['chunk' => 1, 'chunks' => 2, 'total' => 3],
            'stations' => [self::station('NEAR-2', 48.18, 10.758, 50.0)],
        ], JSON_THROW_ON_ERROR);
        self::post($client, 'charging-germany', $chunk1);
        static::assertResponseIsSuccessful();

        $stations = static::getContainer()->get(NationalChargingStationRepository::class);
        static::assertInstanceOf(NationalChargingStationRepository::class, $stations);
        static::assertSame(3, $stations->count([]));
        $within = $stations->findWithin(48.1789, 10.7569, 5.0);
        static::assertCount(2, $within);
        static::assertSame('NEAR-2', $within[0]->externalId);
        static::assertSame('NEAR-1', $within[1]->externalId);

        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $run = $runs->findLatest(ImportType::CHARGING);
        static::assertInstanceOf(ImportRun::class, $run);
        static::assertSame(ImportStatus::Success, $run->status);
        static::assertSame(3, $run->rowCount);

        // Chunk 0 replaces the previous stations
        $replace = json_encode([
            'meta' => ['chunk' => 0, 'chunks' => 1, 'total' => 1],
            'stations' => [self::station('ONLY-1', 48.179, 10.757, 22.0)],
        ], JSON_THROW_ON_ERROR);
        self::post($client, 'charging-germany', $replace);
        static::assertResponseIsSuccessful();
        static::assertSame(1, $stations->count([]));
        static::assertSame('ONLY-1', $stations->findOneBy([])?->externalId);
    }

    public function testChargingGermanyKeepsOldRowsWhenAChunkFails(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $keep = json_encode([
            'meta' => ['chunk' => 0, 'chunks' => 1, 'total' => 1],
            'stations' => [self::station('KEEP-1', 48.179, 10.757, 22.0)],
        ], JSON_THROW_ON_ERROR);
        self::post($client, 'charging-germany', $keep);
        static::assertResponseIsSuccessful();

        $broken = json_encode([
            'meta' => ['chunk' => 0, 'chunks' => 1, 'total' => 2],
            'stations' => [
                self::station('NEW-1', 48.179, 10.757, 22.0),
                [...self::station('TOO-LONG', 48.179, 10.757, 22.0), 'externalId' => str_repeat('x', 200)],
            ],
        ], JSON_THROW_ON_ERROR);
        self::post($client, 'charging-germany', $broken);
        static::assertResponseStatusCodeSame(422);

        $stations = static::getContainer()->get(NationalChargingStationRepository::class);
        static::assertInstanceOf(NationalChargingStationRepository::class, $stations);
        static::assertSame(1, $stations->count([]));
        static::assertSame('KEEP-1', $stations->findOneBy([])?->externalId);
        $runs = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $runs);
        $run = $runs->findLatest(ImportType::CHARGING);
        static::assertInstanceOf(ImportRun::class, $run);
        static::assertSame(ImportStatus::Failed, $run->status);
    }

    public function testChargingGermanyRejectsInvalidPayloads(): void
    {
        $client = static::createClient();
        self::post($client, 'charging-germany', 'nope', auth: false);
        static::assertResponseStatusCodeSame(401);

        self::post($client, 'charging-germany', 'nope');
        static::assertResponseStatusCodeSame(400);

        self::post($client, 'charging-germany', '{"stations": [{}]}');
        static::assertResponseStatusCodeSame(422);

        self::post($client, 'charging-germany', '{"meta": {"chunk": 0, "chunks": 1, "total": 1}, "stations": []}');
        static::assertResponseStatusCodeSame(422);

        // Invalid record in the chunk
        self::post($client, 'charging-germany', json_encode([
            'meta' => ['chunk' => 0, 'chunks' => 1, 'total' => 1],
            'stations' => [['externalId' => 'x']],
        ], JSON_THROW_ON_ERROR));
        static::assertResponseStatusCodeSame(422);
    }

    public function testChargingNdjsonFileImport(): void
    {
        $file = sys_get_temp_dir() . '/charging-' . uniqid() . '.ndjson';
        $lines = [
            ['meta' => ['generatedAt' => '2026-12-17T10:00:00+00:00', 'national' => true]],
            self::station('A', 48.179, 10.757),
            self::station('B', 48.181, 10.759, 50.0),
        ];
        file_put_contents($file, self::ndjson($lines));

        try {
            $importer = static::getContainer()->get(NationalChargingNdjsonImporter::class);
            static::assertInstanceOf(NationalChargingNdjsonImporter::class, $importer);
            $importer->importFile($file, 1);

            $em = self::em();
            static::assertSame(2, $em->getRepository(\App\Entity\NationalChargingStation::class)->count([]));
            $run = $em->getRepository(ImportRun::class)->findOneBy(['type' => ImportType::CHARGING]);
            static::assertInstanceOf(ImportRun::class, $run);
            static::assertSame(ImportStatus::Success, $run->status);
            static::assertSame(2, $run->rowCount);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
