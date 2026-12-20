<?php

declare(strict_types=1);

namespace App\Tests\Functional\Scenario;

use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Place\PlaceResolver;
use App\Scenario\PlaceReferenceYear;
use App\Tests\Functional\EstimationTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class PlaceReferenceYearCacheTest extends EstimationTestCase
{
    public function testCacheIsRebuiltWhenOrientationBucketsChange(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        ReferenceYearBuilderTest::mockArchive(500.0);
        $places = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $places);
        $berlin = $places->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $berlin);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);
        $em->persist(new OrientationBucket($berlin, 180, 30, 1.0, 100.0, 10));
        $em->flush();
        $cache = static::getContainer()->get(PlaceReferenceYear::class);
        static::assertInstanceOf(PlaceReferenceYear::class, $cache);

        $first = $cache->load($berlin, 2026);
        static::assertNotNull($first);
        $firstYield = $first['pvPerKwp'][0] ?? null;
        static::assertNotNull($firstYield);

        $connection = $em->getConnection();
        $bucketId = $connection->fetchOne('SELECT id FROM orientation_bucket WHERE place_id = ?', [$berlin->id]);
        static::assertNotFalse($bucketId);
        $connection->executeStatement('UPDATE orientation_bucket SET factor = factor * 0.5 WHERE id = ?', [$bucketId]);
        $em->clear();
        $reloaded = $places->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $reloaded);

        $second = $cache->load($reloaded, 2026);
        static::assertNotNull($second);
        static::assertNotSame($firstYield, $second['pvPerKwp'][0] ?? null);
    }
}
