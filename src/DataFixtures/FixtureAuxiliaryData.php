<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Daily\DailyGenerationBuilder;
use App\Entity\GridSignal;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Market\MarketDayUpdater;
use App\Repository\WeatherHourRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Persistence\ObjectManager;

/**
 * Synthetic weather, grid prices, market days and daily figures for the default place so local fixtures show a
 * complete dashboard without external requests.
 */
final readonly class FixtureAuxiliaryData
{
    public function __construct(
        private WeatherHourRepository $weatherHours,
        private MarketDayUpdater $marketDays,
        private DailyGenerationBuilder $daily,
    ) {}

    public function load(ObjectManager $manager, Place $place, DateTimeImmutable $now): void
    {
        $this->seedWeather($manager, $place, $now);
        $this->seedGridSignals($manager, $place, $now);
        $manager->flush();
        $this->marketDays->update($place);
        $this->daily->updateRecent($place);
    }

    private function seedWeather(ObjectManager $manager, Place $place, DateTimeImmutable $now): void
    {
        $zone = new DateTimeZone('Europe/Berlin');
        $start = new DateTimeImmutable('yesterday 00:00', $zone);
        $temperatures = [];
        for ($ts = $start->getTimestamp(); $ts < $start->modify('+3 days')->getTimestamp(); $ts += 3600) {
            $hour = (int) new DateTimeImmutable('@' . $ts)
                ->setTimezone($zone)
                ->format('G');
            $temperatures[$ts] = round(5.0 + (4.0 * sin((($hour - 8) / 24) * 2 * M_PI)), 1);
        }
        $count = $this->weatherHours->upsert($place, $temperatures, WeatherHourRepository::FORECAST, $now);
        $run = new ImportRun(ImportType::WEATHER, $now, $place);
        $run->succeed($count, $now, 'Synthetic weather fixture');
        $manager->persist($run);
    }

    private function seedGridSignals(ObjectManager $manager, Place $place, DateTimeImmutable $now): void
    {
        $zone = new DateTimeZone('Europe/Berlin');
        $start = new DateTimeImmutable('yesterday 00:00', $zone);
        $fetchedAt = $now->setTimezone(new DateTimeZone('UTC'));
        for ($ts = $start->getTimestamp(); $ts < $start->modify('+3 days')->getTimestamp(); $ts += 900) {
            $hour = (int) new DateTimeImmutable('@' . $ts)
                ->setTimezone($zone)
                ->format('G');
            $good = $hour >= 10 && $hour < 14;
            $signal = new GridSignal(new DateTimeImmutable('@' . $ts), $fetchedAt, $place);
            $signal->recordPrice($good ? 60.0 : 120.0, $fetchedAt);
            $signal->recordRenewableShare($good ? 80.0 : 40.0, $fetchedAt);
            $signal->recordTrafficLight($good ? 2 : 1, $fetchedAt);
            $manager->persist($signal);
        }
    }
}
