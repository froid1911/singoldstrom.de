<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Entity\ImportRun;
use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Entity\PlaceAggregate;
use App\Enum\ImportType;
use App\Tests\Functional\EstimationTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Every visitor refresh leaves the satellite and auxiliary work to the cron: one cron run must stay bounded however
 * many places visitors opened (test configuration: at most two deferred places per run).
 */
final class CronDeferredPlacesTest extends EstimationTestCase
{
    private static function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    private static function deferredPlace(string $plz): Place
    {
        $em = self::em();
        $place = new Place(
            $plz,
            'Ort ' . $plz,
            51.05,
            13.74,
            new DateTimeImmutable('2026-12-17 10:00:00 UTC'),
            state: 'Sachsen',
        );
        $em->persist($place);
        $em->persist(new PlaceAggregate($plz, ['pv' => ['buckets' => []]], new DateTimeImmutable(self::NOW)));
        $em->persist(new OrientationBucket($place, 0, 30, 1.0, 100.0, 1));
        $run = new ImportRun(ImportType::IRRADIANCE, new DateTimeImmutable('2026-12-17 10:00:00 UTC'), $place);
        $run->succeed(1, new DateTimeImmutable('2026-12-17 10:00:01 UTC'), '1 estimates, auxiliary updates deferred');
        $em->persist($run);
        $em->flush();

        return $place;
    }

    private static function cronRuns(Place $place): int
    {
        return self::em()
            ->getRepository(ImportRun::class)
            ->count(['type' => ImportType::IRRADIANCE, 'place' => $place]);
    }

    public function testOneRunCompletesAtMostTheConfiguredNumberOfDeferredPlaces(): void
    {
        static::mockTime(self::NOW);
        $client = static::createClient();
        $client->disableReboot();
        self::mockOpenMeteo();
        $places = [self::deferredPlace('01067'), self::deferredPlace('01069'), self::deferredPlace('01097')];

        $client->request('GET', '/api/internal/cron/irradiance?token=test-cron-token');
        static::assertResponseIsSuccessful();

        // The place left over is still deferred and comes first in the next run
        static::assertSame([2, 2, 1], array_map(self::cronRuns(...), $places));
    }

    public function testDeferredPlacesDoNotWaitForARetryWhenOpenMeteoLimitsTheRate(): void
    {
        static::mockTime(self::NOW);
        $client = static::createClient();
        $client->disableReboot();
        self::mockOpenMeteo(new MockResponse('{"reason": "Minutely API request limit exceeded"}', [
            'http_code' => 429,
        ]));
        self::deferredPlace('01067');
        self::deferredPlace('01069');

        $client->request('GET', '/api/internal/cron/irradiance?token=test-cron-token');

        // The default place may wait 70 s once; visitors' places are retried by the next visit or run instead
        $slept = Clock::get()->now()->getTimestamp() - new DateTimeImmutable(self::NOW)->getTimestamp();
        static::assertLessThanOrEqual(70, $slept);
    }
}
