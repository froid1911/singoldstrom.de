<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;
use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Estimation\IrradianceUpdater;
use App\Repository\OrientationBucketRepository;
use App\Repository\PlaceAggregateRepository;
use App\Repository\PvUnitRepository;
use App\Weather\WeatherUpdater;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Makes nationwide places usable on first visit: materialises the orientation buckets of the postal code aggregate and
 * runs the estimation/price/weather update for the place when its data is stale (at most every ten minutes).
 * Places with own imported units are handled by the regular cron instead.
 */
final readonly class PlaceRefresher
{
    /** Forecast requests under the lock end before parallel visitors stop waiting for the run */
    private const float FORECAST_BUDGET_SECONDS = PlaceRefreshLock::WAIT_SECONDS - 4;

    public function __construct(
        private PlaceAggregateRepository $aggregates,
        private RegionAggregateProvider $regions,
        private PvUnitRepository $pvUnits,
        private OrientationBucketRepository $buckets,
        private EntityManagerInterface $entityManager,
        private IrradianceUpdater $irradiance,
        private WeatherUpdater $weather,
        private PlaceRefreshLock $lock,
        private RefreshBudget $budget,
        private LoggerInterface $logger,
    ) {}

    public function ensure(Place $place): void
    {
        if ($place->isDefault) {
            return;
        }
        $aggregate = $place->isArea()
            ? $this->regions->data($place->plz)
            : $this->aggregates->findByPlz($place->plz)?->data;
        if (null === $aggregate || null !== $this->pvUnits->findOneBy(['place' => $place])) {
            return;
        }
        $hasBuckets = [] !== $this->buckets->findAllForPlace($place);
        if ($hasBuckets && ($this->lock->isFresh($place) || $this->lock->recentlyFailed($place))) {
            return;
        }
        // Over budget: show what is stored instead of calling Open-Meteo and KBA for yet another place
        if (!$this->budget->hasRemaining()) {
            $this->logger->warning('Refresh budget used up, place {plz} not refreshed', ['plz' => $place->plz]);

            return;
        }
        $fullRefresh = $hasBuckets;
        $handle = $this->lock->acquire($place);
        if (null === $handle) {
            $this->lock->waitForResult($place);

            return;
        }
        try {
            // Materialise under the lock: parallel requests for a new place must not insert the same buckets twice.
            if (0 === $this->materializeBucketsIfMissing($place, $aggregate)) {
                return; // no PV capacity in this postal code: nothing to estimate
            }
            if (!$this->lock->isFresh($place) && !$this->lock->recentlyFailed($place) && $this->budget->take()) {
                $this->refresh($place, $fullRefresh);
            }
        } finally {
            $this->lock->release($handle);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return int number of buckets of the place (0 when the aggregate has none)
     */
    private function materializeBucketsIfMissing(Place $place, array $data): int
    {
        $existing = $this->buckets->findAllForPlace($place);
        if ([] !== $existing) {
            return count($existing);
        }

        return $this->materializeBuckets($place, $data);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return int number of materialized buckets
     */
    private function materializeBuckets(Place $place, array $data): int
    {
        $list = Aggregate::list(Aggregate::section(Aggregate::section($data, 'pv'), 'buckets'));
        if ([] === $list) {
            return 0;
        }
        foreach ($list as $bucket) {
            $this->entityManager->persist(
                new OrientationBucket(
                    $place,
                    Aggregate::int($bucket, 'azimuthDeg'),
                    Aggregate::int($bucket, 'tiltDeg'),
                    Aggregate::float($bucket, 'factor'),
                    Aggregate::float($bucket, 'totalKwp'),
                    Aggregate::int($bucket, 'unitCount'),
                ),
            );
        }
        $this->entityManager->flush();

        return count($list);
    }

    private function refresh(Place $place, bool $full = true): void
    {
        try {
            // Forecast only, without retry: satellite correction and auxiliary updates stay out of the parallel
            // visitors' wait, the run is marked deferred and the cron completes it
            $this->irradiance->update($place, false, 0, self::FORECAST_BUDGET_SECONDS);
        } catch (Throwable $exception) {
            $this->logger->warning('Refresh of place {plz} failed: {message}', [
                'plz' => $place->plz,
                'message' => $exception->getMessage(),
            ]);
        }
        try {
            $this->weather->updateIfDue($place, $full);
        } catch (Throwable $exception) {
            $this->logger->warning('Weather refresh of place {plz} failed: {message}', [
                'plz' => $place->plz,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
