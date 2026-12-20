<?php

declare(strict_types=1);

namespace App\Tests\Functional\Weather;

use App\Entity\Place;
use App\Place\PlaceResolver;
use App\Repository\WeatherHourRepository;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class WeatherHourRepositoryTest extends KernelTestCase
{
    private static function defaultPlace(): Place
    {
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);

        return $resolver->defaultPlace();
    }

    private static function repository(): WeatherHourRepository
    {
        static::bootKernel();
        $repository = static::getContainer()->get(WeatherHourRepository::class);
        static::assertInstanceOf(WeatherHourRepository::class, $repository);

        return $repository;
    }

    public function testUpsertKeepsArchiveRowsAndReadsRanges(): void
    {
        $repository = self::repository();
        $place = self::defaultPlace();
        $now = new DateTimeImmutable('2026-12-17 11:00 UTC');
        $h0 = new DateTimeImmutable('2026-12-10 00:00 UTC')->getTimestamp();

        static::assertNull($repository->earliestHour($place));
        static::assertSame(0, $repository->upsert($place, [], WeatherHourRepository::FORECAST, $now));
        static::assertSame(2, $repository->upsert(
            $place,
            [$h0 => -1.0, $h0 + 3600 => -2.0],
            WeatherHourRepository::ARCHIVE,
            $now,
        ));
        // Forecast: overwrites nothing from the archive, adds the new hour
        static::assertSame(1, $repository->upsert(
            $place,
            [$h0 => 5.0, $h0 + 7200 => 3.0],
            WeatherHourRepository::FORECAST,
            $now,
        ));
        // Forecast over forecast: updates
        static::assertSame(1, $repository->upsert($place, [$h0 + 7200 => 4.0], WeatherHourRepository::FORECAST, $now));

        static::assertSame(
            [$h0 => -1.0, $h0 + 3600 => -2.0, $h0 + 7200 => 4.0],
            $repository->temperatures(
                $place,
                new DateTimeImmutable('@' . $h0),
                new DateTimeImmutable('@' . ($h0 + 10_800)),
            ),
        );
        static::assertSame(
            [],
            $repository->temperatures(
                $place,
                new DateTimeImmutable('@' . ($h0 + 10_800)),
                new DateTimeImmutable('@' . ($h0 + 20_000)),
            ),
        );
        static::assertEquals(new DateTimeImmutable('2026-12-10 00:00 UTC'), $repository->earliestHour($place));
    }
}
