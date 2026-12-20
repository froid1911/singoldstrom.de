<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\GenerationEstimate;
use App\Entity\ImportRun;
use App\Enum\ImportType;
use App\Estimation\GenerationEstimator;
use App\Place\PlaceResolver;
use App\Repository\OrientationBucketRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Synthetic clear-sky estimates for yesterday, today and tomorrow for every known place (Open-Meteo is mocked in
 * development).
 */
final readonly class FixtureEstimates
{
    public function __construct(
        private OrientationBucketRepository $buckets,
        private PlaceResolver $places,
        private FixtureAuxiliaryData $auxiliary,
        #[Autowire('%app.estimation.performance_ratio%')]
        private float $performanceRatio,
    ) {}

    public function load(ObjectManager $manager): void
    {
        $start = new DateTimeImmutable('yesterday 00:00', new DateTimeZone('Europe/Berlin'));
        $from = $start->getTimestamp() - 3600;
        $to = $from + (3 * 86_400) + 7200;
        // Yesterday hazy, today clear, tomorrow mixed
        $clearness = static fn(int $ts): float => match (true) {
            $ts < ($from + 86_400 + 3600) => 0.45,
            $ts < ($from + (2 * 86_400) + 3600) => 0.95,
            default => 0.7,
        };

        $now = new DateTimeImmutable();
        $defaultPlaces = [];
        foreach ($this->places->all() as $place) {
            $inputs = [];
            foreach ($this->buckets->findAllForPlace($place) as $bucket) {
                $series = [];
                for ($ts = $from; $ts < $to; $ts += 900) {
                    $series[$ts] = ClearSkyIrradiance::gti(
                        $ts,
                        $place->latitude,
                        $place->longitude,
                        $bucket->azimuthDeg,
                        $bucket->tiltDeg,
                        $clearness($ts),
                    );
                }
                $inputs[] = ['kwp' => $bucket->totalKwp, 'factor' => $bucket->factor, 'series' => $series];
            }
            if ([] === $inputs) {
                continue; // nationwide aggregate places get their buckets and estimates on first visit
            }

            foreach (GenerationEstimator::estimate($inputs, $this->performanceRatio) as $ts => $value) {
                $manager->persist(
                    new GenerationEstimate(
                        $place,
                        new DateTimeImmutable('@' . $ts),
                        $value['kw'],
                        $value['irradiance'],
                        'fixture',
                        $now,
                    ),
                );
            }

            $run = new ImportRun(ImportType::IRRADIANCE, $now, $place);
            $run->succeed(count($inputs), $now, 'Synthetic clear-sky fixture');
            $manager->persist($run);
            if ($place->isDefault) {
                $defaultPlaces[] = $place;
            }
        }
        $manager->flush();

        foreach ($defaultPlaces as $place) {
            $this->auxiliary->load($manager, $place, $now);
        }
    }
}
