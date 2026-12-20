<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Entity\ImportRun;
use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Entity\PlaceAggregate;
use App\Enum\ImportType;
use App\Place\PlaceRefreshLock;
use App\Tests\Functional\EstimationTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The 15-minute cron and a visitor's lazy refresh must not write the same place at the same time.
 */
final class CronPlaceLockTest extends EstimationTestCase
{
    private static function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    public function testCronSkipsAPlaceWhileAVisitorRefreshesIt(): void
    {
        static::mockTime(self::NOW);
        $client = static::createClient();
        $client->disableReboot();
        self::mockOpenMeteo();

        $em = self::em();
        $place = new Place(
            '01067',
            'Dresden',
            51.05,
            13.74,
            new DateTimeImmutable('2026-12-17 10:00:00 UTC'),
            state: 'Sachsen',
        );
        $em->persist($place);
        $em->persist(new PlaceAggregate('01067', ['pv' => ['buckets' => []]], new DateTimeImmutable(self::NOW)));
        $em->persist(new OrientationBucket($place, 0, 30, 1.0, 100.0, 1));
        $deferredRun = new ImportRun(ImportType::IRRADIANCE, new DateTimeImmutable('2026-12-17 10:00:00 UTC'), $place);
        $deferredRun->succeed(
            1,
            new DateTimeImmutable('2026-12-17 10:00:01 UTC'),
            '1 estimates, auxiliary updates deferred',
        );
        $em->persist($deferredRun);
        $em->flush();

        // A visitor's refresh holds the place lock and writes the same estimates right now
        $lock = static::getContainer()->get(PlaceRefreshLock::class);
        static::assertInstanceOf(PlaceRefreshLock::class, $lock);
        $handle = $lock->acquire($place);
        static::assertNotNull($handle);
        try {
            $client->request('GET', '/api/internal/cron/irradiance?token=test-cron-token');
        } finally {
            $lock->release($handle);
        }
        static::assertResponseIsSuccessful();

        $latest = self::em()
            ->getRepository(ImportRun::class)
            ->findOneBy(['type' => ImportType::IRRADIANCE, 'place' => $place], ['id' => 'DESC']);
        static::assertInstanceOf(ImportRun::class, $latest);
        static::assertSame($deferredRun->id, $latest->id);
    }
}
