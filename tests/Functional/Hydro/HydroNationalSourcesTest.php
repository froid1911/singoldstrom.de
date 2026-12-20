<?php

declare(strict_types=1);

namespace App\Tests\Functional\Hydro;

use App\Entity\HydroGauge;
use App\Entity\HydroUnit;
use App\Entity\Place;
use App\Enum\UnitStatus;
use App\Hydro\GlofasClient;
use App\Hydro\PegelOnlineClient;
use App\Mastr\HydroUnitRecord;
use App\Place\PlaceResolver;
use App\Tests\Functional\Api\ApiTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class HydroNationalSourcesTest extends ApiTestCase
{
    private static function addHydroUnit(Place $place, string $number = 'SEE900000000401'): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);
        $record = new HydroUnitRecord(
            $number,
            120.0,
            100.0,
            new DateTimeImmutable('1990-01-01'),
            null,
            UnitStatus::Operating,
            $place->plz,
            $place->name,
            52.5,
            13.4,
        );
        $em->persist(HydroUnit::fromRecord($record, new DateTimeImmutable('2026-12-17 UTC'), $place));
        $em->flush();
    }

    private static function berlin(): Place
    {
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);
        $place = $resolver->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $place);

        return $place;
    }

    public function testAssignsANearbyPegelOnlineStationAutomatically(): void
    {
        $this->world(withEstimates: false);
        $berlin = self::berlin();
        self::addHydroUnit($berlin);

        $calls = 0;
        $client = new MockHttpClient(static function (string $_method, string $url) use (&$calls): JsonMockResponse {
            ++$calls;
            if (str_contains($url, '/stations.json')) {
                return new JsonMockResponse([[
                    'uuid' => 'station-berlin-1',
                    'shortname' => 'BERLIN',
                    'latitude' => 52.51,
                    'longitude' => 13.41,
                    'water' => ['longname' => 'Spree'],
                    'timeseries' => [['shortname' => 'Q', 'unit' => 'm³/s']],
                ]]);
            }

            return new JsonMockResponse([
                ['timestamp' => '2026-12-17T11:45:00+01:00', 'value' => 5.0],
                ['timestamp' => '2026-12-16T11:45:00+01:00', 'value' => 5.0],
                ['timestamp' => '2026-12-15T11:45:00+01:00', 'value' => 5.0],
            ]);
        });
        static::getContainer()->set(PegelOnlineClient::class, new PegelOnlineClient($client));

        $first = $this->get('/api/hydro?plz=10317');

        static::assertTrue($first['calibrated']);
        static::assertSame(1, $first['units']);
        static::assertSame(100.0, $first['capacityKw']);
        static::assertNotNull($first['nowKw']);
        static::assertSame('pegelonline', $first['gauges'][0]['source']);
        static::assertSame('Spree', $first['gauges'][0]['river']);
        static::assertSame(5.0, $first['gauges'][0]['flowM3s']);
        static::assertSame('pegelonline:' . 'station-berlin-1', $first['assumptions']['gauges'][0]['key']);
        $callsAfterFirst = $calls;

        // The assignment is persisted: a second request does not query PEGELONLINE again.
        $second = $this->get('/api/hydro?plz=10317');
        static::assertSame($callsAfterFirst, $calls);
        static::assertSame($first['nowKw'], $second['nowKw']);
    }

    public function testCronRefreshesDynamicGaugeFlows(): void
    {
        $this->world(withEstimates: false);
        self::berlin();
        self::addHydroUnit(self::berlin());
        $value = 5.0;
        static::getContainer()->set(PegelOnlineClient::class, new PegelOnlineClient(new MockHttpClient(static function (
            string $_method,
            string $url,
        ) use (&$value): JsonMockResponse {
            if (str_contains($url, '/stations.json')) {
                return new JsonMockResponse([[
                    'uuid' => 'station-berlin-1',
                    'shortname' => 'BERLIN',
                    'latitude' => 52.51,
                    'longitude' => 13.41,
                    'water' => ['shortname' => 'SPREE'],
                    'timeseries' => [['shortname' => 'Q', 'unit' => 'm³/s']],
                ]]);
            }

            return new JsonMockResponse([['timestamp' => '2026-12-17T12:55:00+01:00', 'value' => $value]]);
        })));
        $this->get('/api/hydro?plz=10317');

        static::mockTime('2026-12-17 12:00:00 UTC');
        self::mockHnd();
        $value = 9.0;
        $updater = static::getContainer()->get(\App\Hydro\RiverFlowUpdater::class);
        static::assertInstanceOf(\App\Hydro\RiverFlowUpdater::class, $updater);

        $run = $updater->updateIfDue();

        static::assertNotNull($run);
        static::assertSame('success', $run->status->value);
        $rows = static::getContainer()->get(\App\Repository\RiverFlowRepository::class);
        static::assertInstanceOf(\App\Repository\RiverFlowRepository::class, $rows);
        static::assertSame(9.0, $rows->latest('pegelonline:station-berlin-1')['flowM3s'] ?? null);
    }

    public function testFallsBackToGlofasWhenNoPegelOnlineStationIsNearby(): void
    {
        $this->world(withEstimates: false);
        $berlin = self::berlin();
        self::addHydroUnit($berlin);
        static::getContainer()->set(
            PegelOnlineClient::class,
            new PegelOnlineClient(new MockHttpClient(new JsonMockResponse([]))),
        );
        static::getContainer()->set(
            GlofasClient::class,
            new GlofasClient(new MockHttpClient(self::glofasResponse(...))),
        );

        $data = $this->get('/api/hydro?plz=10317');

        static::assertTrue($data['calibrated']);
        static::assertSame(1, $data['units']);
        static::assertNotNull($data['nowKw']);
        static::assertSame('glofas', $data['gauges'][0]['source']);
        static::assertStringContainsString('GloFAS', $data['gauges'][0]['name']);
        static::assertSame(0.472, $data['shareOfCapacity']);
    }

    public function testGloFasResponseIsStoredAsADailyGauge(): void
    {
        $this->world(withEstimates: false);
        $berlin = self::berlin();
        self::addHydroUnit($berlin);
        static::getContainer()->set(
            PegelOnlineClient::class,
            new PegelOnlineClient(new MockHttpClient(new JsonMockResponse([]))),
        );
        static::getContainer()->set(
            GlofasClient::class,
            new GlofasClient(new MockHttpClient(self::glofasResponse(...))),
        );

        $this->get('/api/hydro?plz=10317');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);
        $gauge = $em->getRepository(HydroGauge::class)->findOneBy(['source' => 'glofas']);
        static::assertInstanceOf(HydroGauge::class, $gauge);
        static::assertSame('daily', $gauge->resolution);
        static::assertSame('10317', $gauge->externalId);
        static::assertNotNull($gauge->designFlowM3s);
        static::assertSame('glofas:' . $berlin->id, $gauge->gaugeKey);
    }

    private static function glofasResponse(): JsonMockResponse
    {
        $times = [];
        $values = [];
        for (
            $day = new DateTimeImmutable('2025-12-17');
            $day <= new DateTimeImmutable('2026-12-17');
            $day = $day->modify('+1 day')
        ) {
            $times[] = $day->format('Y-m-d');
            $values[] = 2.0;
        }

        return new JsonMockResponse(['daily' => ['time' => $times, 'river_discharge' => $values]]);
    }
}
