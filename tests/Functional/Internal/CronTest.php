<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Entity\GenerationEstimate;
use App\Entity\ImportRun;
use App\Entity\OrientationBucket;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Tests\Functional\EstimationTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CronTest extends EstimationTestCase
{
    private static function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    public function testMastrImportBuildsOrientationBuckets(): void
    {
        static::bootKernel();
        self::importMastrFixture();

        $buckets = self::em()->getRepository(OrientationBucket::class)->findAll();
        $byPlane = [];
        foreach ($buckets as $bucket) {
            $byPlane[$bucket->azimuthDeg . '/' . $bucket->tiltDeg . '/' . $bucket->factor] = $bucket->totalKwp;
        }

        // Operating units of the fixture: S/30 (9.86 + 749.5), EW/13 (14.4 split), SW/90 (0.8), E/3 (6.2)
        static::assertEqualsWithDelta(759.36, $byPlane['0/30/1'], 0.001);
        static::assertEqualsWithDelta(7.2, $byPlane['-90/13/1'], 0.001);
        static::assertEqualsWithDelta(7.2, $byPlane['90/13/1'], 0.001);
        static::assertEqualsWithDelta(0.8, $byPlane['45/90/1'], 0.001);
        static::assertEqualsWithDelta(6.2, $byPlane['-90/3/1'], 0.001);
        static::assertCount(5, $buckets);
    }

    public function testCronRequiresToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/internal/cron/irradiance?token=wrong');
        static::assertResponseStatusCodeSame(401);

        // The import token does not open cron endpoints
        $client->request('GET', '/api/internal/cron/irradiance?token=test-import-token');
        static::assertResponseStatusCodeSame(401);
    }

    public function testCronStoresEstimatesIdempotently(): void
    {
        static::mockTime(self::NOW);
        $client = static::createClient();
        $client->disableReboot();
        self::importMastrFixture();
        self::mockOpenMeteo();

        $client->request('GET', '/api/internal/cron/irradiance?token=test-cron-token');
        static::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        static::assertSame('success', $data['status']);
        // 384 quarter hours, the last one is null in every series
        static::assertSame(383, $data['rowCount']);

        // Second run updates instead of inserting
        $client->request('POST', '/api/internal/cron/irradiance', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-cron-token',
        ]);
        static::assertResponseIsSuccessful();

        $repository = self::em()->getRepository(GenerationEstimate::class);
        static::assertSame(383, $repository->count());

        $noon = $repository->findOneBy(['timestamp' => new DateTimeImmutable('2026-12-17 11:15:00')]);
        static::assertInstanceOf(GenerationEstimate::class, $noon);
        // ≈ 759 kWp × ~420 W/m² × 0.8 plus the small buckets
        static::assertEqualsWithDelta(262.0, $noon->estimatedKw, 15.0);
        static::assertSame('open-meteo', $noon->source);
    }

    public function testCronReportsFailures(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        self::mockOpenMeteo(new MockResponse('', ['http_code' => 503]));

        // No buckets yet
        $client->request('GET', '/api/internal/cron/irradiance?token=test-cron-token');
        static::assertResponseStatusCodeSame(502);

        // Open-Meteo down
        self::importMastrFixture();
        $client->request('GET', '/api/internal/cron/irradiance?token=test-cron-token');
        static::assertResponseStatusCodeSame(502);

        $run = self::em()
            ->getRepository(ImportRun::class)
            ->findOneBy(['type' => ImportType::Irradiance], ['id' => 'DESC']);
        static::assertInstanceOf(ImportRun::class, $run);
        static::assertSame(ImportStatus::Failed, $run->status);
    }
}
