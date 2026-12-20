<?php

declare(strict_types=1);

namespace App\Estimation;

use App\Entity\ImportRun;
use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Repository\ImportRunRepository;
use App\Repository\OrientationBucketRepository;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;

/**
 * Runs every 15 minutes: irradiance per orientation bucket → estimate → upsert per timestamp.
 * Once per hour the past days are corrected with satellite irradiance (weather models miss fog); corrected rows
 * are never overwritten by the forecast again. Idempotent; only HTTP calls and a few hundred row updates.
 * Afterwards the grid signals for „Beste Zeit für Strom“ are refreshed when due.
 */
final readonly class IrradianceUpdater
{
    public const string SOURCE = GenerationEstimateStore::SOURCE;
    public const string SOURCE_SATELLITE = GenerationEstimateStore::SOURCE_SATELLITE;

    public function __construct(
        private OrientationBucketRepository $buckets,
        private GenerationEstimateStore $store,
        private ImportRunRepository $importRuns,
        private OpenMeteoClient $client,
        private SatelliteIrradianceClient $satellite,
        private EventDispatcherInterface $dispatcher,
        private IrradianceAuxiliaryUpdater $auxiliary,
        private ClockInterface $clock,
        #[Autowire('%app.estimation.performance_ratio%')]
        private float $performanceRatio,
        #[Autowire('%app.estimation.retry_seconds%')]
        private int $retrySeconds,
    ) {}

    /**
     * @param float|null $maxSeconds time budget for the forecast requests (visitor refreshes under the place lock)
     */
    public function update(
        Place $place,
        bool $withAuxiliary = true,
        ?int $retrySeconds = null,
        ?float $maxSeconds = null,
    ): ImportRun {
        $run = new ImportRun(ImportType::IRRADIANCE, $this->clock->now(), $place);
        $this->importRuns->save($run);

        $count = 0;
        $message = '';
        $error = null;
        try {
            $buckets = $this->buckets($place);
            [$series, $retried] = ForecastRetry::fetch(
                $this->client,
                $this->clock,
                $retrySeconds ?? $this->retrySeconds,
                $place,
                $this->planes($buckets),
                $maxSeconds,
            );
            $count = $this->store->store($place, $this->estimate($buckets, $series), self::SOURCE);
            $message = sprintf(
                '%d estimates%s%s',
                $count,
                null === $retried ? '' : ', retried after HTTP ' . $retried,
                match ($withAuxiliary) {
                    true => $this->correct($place, $buckets),
                    false => '',
                },
            );
        } catch (HttpClientException|RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $suffix = match ($withAuxiliary) {
            true => $this->auxiliary->update($place),
            false => ', auxiliary updates deferred',
        };
        match (true) {
            null === $error => $run->succeed($count, $this->clock->now(), $message . $suffix),
            default => $run->fail($error . $suffix, $this->clock->now()),
        };

        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));

        return $run;
    }

    /**
     * @return list<OrientationBucket>
     */
    private function buckets(Place $place): array
    {
        $buckets = array_values($this->buckets->findAllForPlace($place));
        if ([] === $buckets) {
            throw new RuntimeException('No orientation buckets. Import the MaStR data first.');
        }

        return $buckets;
    }

    /**
     * @param list<OrientationBucket> $buckets
     *
     * @return array<string, PlaneOfArray>
     */
    private function planes(array $buckets): array
    {
        $planes = [];
        foreach ($buckets as $bucket) {
            $planes[$this->planeKey($bucket)] = new PlaneOfArray($bucket->azimuthDeg, $bucket->tiltDeg);
        }

        return $planes;
    }

    /**
     * @param list<OrientationBucket> $buckets
     * @param array<string, array<int, float|null>> $series plane key => timestamp => GTI
     *
     * @return array<int, array{kw: float, irradiance: float}>
     */
    private function estimate(array $buckets, array $series): array
    {
        $inputs = array_map(fn(OrientationBucket $bucket): array => [
            'kwp' => $bucket->totalKwp,
            'factor' => $bucket->factor,
            'series' => $series[$this->planeKey($bucket)] ?? [],
        ], $buckets);

        return GenerationEstimator::estimate($inputs, $this->performanceRatio);
    }

    /**
     * Satellite correction, only in the first run of each hour (the data arrives with 1–2 hours delay).
     * A failure here must not fail the run: the forecast values are already stored.
     *
     * @param list<OrientationBucket> $buckets
     *
     * @return string suffix for the run message
     */
    private function correct(Place $place, array $buckets): string
    {
        $now = $this->clock->now();
        if (!$this->satellite->isEnabled() || (int) $now->format('i') >= 15) {
            return '';
        }

        try {
            $series = IrradianceSeries::complete(
                $this->satellite->fetch($this->planes($buckets), $place->latitude, $place->longitude),
                $now->getTimestamp(),
            );
            $count = $this->store->store($place, $this->estimate($buckets, $series), self::SOURCE_SATELLITE);
        } catch (HttpClientException|RuntimeException $exception) {
            return ', satellite correction failed: ' . $exception->getMessage();
        }

        return sprintf(', %d corrected by satellite', $count);
    }

    /** Irradiance only depends on the angles, not on the yield factor */
    private function planeKey(OrientationBucket $bucket): string
    {
        return $bucket->azimuthDeg . '/' . $bucket->tiltDeg;
    }
}
