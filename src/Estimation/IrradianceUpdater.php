<?php

declare(strict_types=1);

namespace App\Estimation;

use App\Entity\GenerationEstimate;
use App\Entity\ImportRun;
use App\Entity\OrientationBucket;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Repository\GenerationEstimateRepository;
use App\Repository\ImportRunRepository;
use App\Repository\OrientationBucketRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;

/**
 * Runs every 15 minutes: irradiance per orientation bucket → estimate → upsert per timestamp.
 * Idempotent; only HTTP calls and a few hundred row updates.
 */
final readonly class IrradianceUpdater
{
    public const string SOURCE = 'open-meteo';

    public function __construct(
        private OrientationBucketRepository $buckets,
        private GenerationEstimateRepository $estimates,
        private ImportRunRepository $importRuns,
        private OpenMeteoClient $client,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
        #[Autowire('%app.estimation.performance_ratio%')]
        private float $performanceRatio,
    ) {}

    public function update(): ImportRun
    {
        $run = new ImportRun(ImportType::Irradiance, $this->clock->now());
        $this->importRuns->save($run);

        try {
            $count = $this->store($this->estimate());
            $run->succeed($count, $this->clock->now(), sprintf('%d estimates', $count));
        } catch (HttpClientException|RuntimeException $exception) {
            $run->fail($exception->getMessage(), $this->clock->now());
        }

        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));

        return $run;
    }

    /**
     * @return array<int, array{kw: float, irradiance: float}>
     */
    private function estimate(): array
    {
        $buckets = $this->buckets->findAll();
        if ([] === $buckets) {
            throw new RuntimeException('No orientation buckets. Import the MaStR data first.');
        }

        $planes = [];
        foreach ($buckets as $bucket) {
            $planes[$this->planeKey($bucket)] = new PlaneOfArray($bucket->azimuthDeg, $bucket->tiltDeg);
        }
        $series = $this->client->fetch($planes);

        $inputs = array_map(fn(OrientationBucket $bucket): array => [
            'kwp' => $bucket->totalKwp,
            'factor' => $bucket->factor,
            'series' => $series[$this->planeKey($bucket)] ?? [],
        ], $buckets);

        return GenerationEstimator::estimate($inputs, $this->performanceRatio);
    }

    /**
     * @param array<int, array{kw: float, irradiance: float}> $values
     */
    private function store(array $values): int
    {
        if ([] === $values) {
            return 0;
        }

        $timestamps = array_keys($values);
        $from = new DateTimeImmutable('@' . min($timestamps));
        $to = new DateTimeImmutable('@' . (max($timestamps) + 1));
        $existing = $this->estimates->findIndexedBetween($from, $to);
        $now = $this->clock->now();

        foreach ($values as $timestamp => $value) {
            $estimate = $existing[$timestamp] ?? null;
            if (null !== $estimate) {
                $estimate->update($value['kw'], $value['irradiance'], $now);
                continue;
            }
            $this->entityManager->persist(
                new GenerationEstimate(
                    new DateTimeImmutable('@' . $timestamp),
                    $value['kw'],
                    $value['irradiance'],
                    self::SOURCE,
                    $now,
                ),
            );
        }
        $this->entityManager->flush();

        return count($values);
    }

    /** Irradiance only depends on the angles, not on the yield factor */
    private function planeKey(OrientationBucket $bucket): string
    {
        return $bucket->azimuthDeg . '/' . $bucket->tiltDeg;
    }
}
