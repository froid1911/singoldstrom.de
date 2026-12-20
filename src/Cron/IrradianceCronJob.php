<?php

declare(strict_types=1);

namespace App\Cron;

use App\Api\PlaceFleet;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Estimation\IrradianceUpdater;
use App\Monitoring\StaleDataMonitor;
use App\Place\PlaceRefreshLock;
use App\Place\PlaceResolver;
use App\Repository\ImportRunRepository;
use App\Repository\OrientationBucketRepository;
use App\Review\ReferenceYearUpdater;
use App\Weather\WeatherUpdater;
use App\Wind\WindForecastUpdater;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs the 15-minute irradiance pipeline for all active places and auxiliary tasks. The HTTP controller only maps
 * the result; all scheduling logic lives in this job.
 */
final readonly class IrradianceCronJob
{
    public function __construct(
        private IrradianceUpdater $updater,
        private WeatherUpdater $weather,
        private WindForecastUpdater $windForecast,
        private ReferenceYearUpdater $referenceYear,
        private PlaceResolver $places,
        private OrientationBucketRepository $buckets,
        private PlaceFleet $fleet,
        private ImportRunRepository $runs,
        private PlaceRefreshLock $lock,
        private StaleDataMonitor $staleMonitor,
        private LoggerInterface $logger,
    ) {}

    public function run(): CronRunResult
    {
        ignore_user_abort(true);
        $status = ImportStatus::Success;
        $rowCount = 0;
        $messages = [];
        $deferredPlaceIds = $this->runs->deferredPlaceIds();
        foreach ($this->places->all() as $place) {
            if (!$this->shouldRun($place, $deferredPlaceIds)) {
                continue;
            }
            // A visitor's refresh writes the same estimates right now: leave the place to it until the next run,
            // two writers would collide on the estimate's unique key and close the EntityManager
            $handle = $this->lock->acquire($place);
            if (null === $handle) {
                $messages[] = sprintf('[%s] %s: refresh in progress, skipped', $place->plz, $place->displayName());
                continue;
            }
            try {
                $run = $this->updater->update($place);
                if (ImportStatus::Success !== $run->status) {
                    $status = ImportStatus::Failed;
                }
                $rowCount += $run->rowCount;
                $messages[] = sprintf('[%s] %s: %s', $place->plz, $place->displayName(), $run->message ?? '');
            } catch (Throwable $exception) {
                $status = ImportStatus::Failed;
                $messages[] = sprintf('[%s] %s: %s', $place->plz, $place->displayName(), $exception->getMessage());
                $this->logger->error('Irradiance update for {plz} failed: {message}', [
                    'plz' => $place->plz,
                    'message' => $exception->getMessage(),
                ]);
            } finally {
                $this->lock->release($handle);
            }
            $this->updateWeather($place);
            $this->updateWind($place);
        }
        $this->runIfDue(fn(): mixed => $this->referenceYear->updateIfDue(), 'Reference year update failed');
        $this->runIfDue(fn(): mixed => $this->staleMonitor->checkDefaultPlace(), 'Stale data monitoring failed');

        return new CronRunResult($status, $rowCount, implode(' | ', $messages));
    }

    /**
     * @param array<int, true> $deferredPlaceIds
     */
    private function shouldRun(Place $place, array $deferredPlaceIds): bool
    {
        if ($place->isDefault) {
            return true;
        }
        $buckets = $this->buckets->findAllForPlace($place);
        $aggregate = $this->fleet->aggregate($place);

        return [] !== $buckets && (null === $aggregate || array_key_exists($place->id ?? 0, $deferredPlaceIds));
    }

    private function updateWeather(Place $place): void
    {
        try {
            $this->weather->updateIfDue($place);
        } catch (Throwable $exception) {
            $this->logger->error('Weather update for {plz} failed: {message}', [
                'plz' => $place->plz,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function updateWind(Place $place): void
    {
        try {
            $this->windForecast->updateIfDue($place);
        } catch (Throwable $exception) {
            $this->logger->error('Wind forecast update for {plz} failed: {message}', [
                'plz' => $place->plz,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function runIfDue(callable $callback, string $label): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            $this->logger->error($label . ': {message}', ['message' => $exception->getMessage()]);
        }
    }
}
