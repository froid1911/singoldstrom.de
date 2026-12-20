<?php

declare(strict_types=1);

namespace App\Tests\Functional\Wind;

use App\Entity\ImportRun;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Repository\ImportRunRepository;
use App\Repository\WindHourRepository;
use App\Tests\Functional\EstimationTestCase;
use App\Wind\WindForecastUpdater;
use ArrayObject;
use DateTimeImmutable;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WindUpdaterTest extends EstimationTestCase
{
    private static function updater(): WindForecastUpdater
    {
        $updater = static::getContainer()->get(WindForecastUpdater::class);
        static::assertInstanceOf(WindForecastUpdater::class, $updater);

        return $updater;
    }

    private static function rows(): WindHourRepository
    {
        $rows = static::getContainer()->get(WindHourRepository::class);
        static::assertInstanceOf(WindHourRepository::class, $rows);

        return $rows;
    }

    public function testStoresForecastHoursAndSkipsWithinTheInterval(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $calls = new ArrayObject();
        $factory = self::windFactory();
        self::mockWind(new MockHttpClient(static function (string $method, string $url) use (
            $calls,
            $factory,
        ): JsonMockResponse {
            $calls->append($url);

            return $factory($method, $url);
        }));

        $run = self::updater()->updateIfDue(self::defaultPlace());

        static::assertNotNull($run);
        static::assertSame(ImportStatus::Success, $run->status);
        static::assertSame(96, $run->rowCount);
        static::assertSame(1, count($calls));
        $latest = self::rows()->latest(self::defaultPlace(), new DateTimeImmutable('2026-12-17 11:00 UTC'));
        static::assertNotNull($latest);
        static::assertSame(7.0, $latest['speedMs']);
        static::assertNull(self::updater()->updateIfDue(self::defaultPlace()));
        static::assertCount(1, $calls);

        static::mockTime('2026-12-17 12:01:00 UTC');
        static::assertNotNull(self::updater()->updateIfDue(self::defaultPlace()));
        static::assertCount(2, $calls);
    }

    public function testFailedFetchIsRecordedAndBacksOff(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $calls = new ArrayObject();
        self::mockWind(new MockHttpClient(static function () use ($calls): MockResponse {
            $calls->append(true);

            return new MockResponse('', ['http_code' => 503]);
        }));

        $run = self::updater()->updateIfDue(self::defaultPlace());

        static::assertNotNull($run);
        static::assertSame(ImportStatus::Failed, $run->status);
        static::assertStringContainsString('503', (string) $run->message);
        static::assertCount(1, $calls);
        static::assertNull(self::updater()->updateIfDue(self::defaultPlace()));
        static::assertCount(1, $calls);

        static::mockTime('2026-12-17 12:01:00 UTC');
        static::assertNotNull(self::updater()->updateIfDue(self::defaultPlace()));
        static::assertCount(2, $calls);
    }

    public function testSkipsWhileAnotherFetchIsRunningButNotBehindAnAbandonedRun(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $calls = new ArrayObject();
        $factory = self::windFactory();
        self::mockWind(new MockHttpClient(static function (string $method, string $url) use (
            $calls,
            $factory,
        ): JsonMockResponse {
            $calls->append($url);

            return $factory($method, $url);
        }));
        $importRuns = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $importRuns);
        // The hourly cron started a fetch a minute ago; a visitor's /api/wind arrives meanwhile
        $importRuns->save(
            new ImportRun(ImportType::WIND, new DateTimeImmutable('2026-12-17 10:59:00 UTC'), self::defaultPlace()),
        );

        static::assertNull(self::updater()->updateIfDue(self::defaultPlace()));
        static::assertCount(0, $calls);

        // A run still "running" after ten minutes was abandoned (process killed) and must not block forever
        static::mockTime('2026-12-17 11:10:00 UTC');
        $run = self::updater()->updateIfDue(self::defaultPlace());
        static::assertNotNull($run);
        static::assertSame(ImportStatus::Success, $run->status);
        static::assertCount(1, $calls);
    }

    public function testRepositoryKeepsHoursApartAndPurgesOldRows(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $place = self::defaultPlace();
        $rows = self::rows();
        $t0 = new DateTimeImmutable('2026-12-17 10:00 UTC')->getTimestamp();
        $old = new DateTimeImmutable('2026-12-01 00:00 UTC')->getTimestamp();

        static::assertSame(0, $rows->upsert($place, [], new DateTimeImmutable('2026-12-17 11:00 UTC')));
        static::assertSame(2, $rows->upsert(
            $place,
            [$old => 3.0, $t0 => 5.0],
            new DateTimeImmutable('2026-12-17 11:00 UTC'),
        ));
        static::assertSame(1, $rows->upsert($place, [$t0 => 6.0], new DateTimeImmutable('2026-12-17 11:00 UTC')));

        static::assertSame(
            [$old => 3.0, $t0 => 6.0],
            $rows->speeds($place, new DateTimeImmutable('2026-12-01 UTC'), new DateTimeImmutable('2026-12-18 UTC')),
        );
        static::assertSame(1, $rows->purgeBefore(new DateTimeImmutable('2026-12-10 UTC')));
        static::assertSame(
            [$t0 => 6.0],
            $rows->speeds($place, new DateTimeImmutable('2026-12-01 UTC'), new DateTimeImmutable('2026-12-18 UTC')),
        );
    }
}
