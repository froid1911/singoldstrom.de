<?php

declare(strict_types=1);

namespace App\Api;

use App\Consumption\ConsumptionEstimator;
use App\Consumption\ConsumptionResolver;
use App\Entity\Place;
use App\Repository\GenerationEstimateRepository;

/**
 * Self-sufficiency: PV estimate ÷ estimated consumption, now and for today so far (balance, not capped).
 * Available for every place whose consumption can be resolved; the source/quality is returned for the UI.
 */
final readonly class ConsumptionProvider
{
    public function __construct(
        private ConsumptionEstimator $estimator,
        private ConsumptionResolver $consumption,
        private GenerationEstimateRepository $estimates,
        private LocalTime $time,
    ) {}

    /**
     * @return array{nowKw: ?float, shareNow: ?float, shareToday: ?float, source: ?string, quality: ?string, qualityLabel: ?string, sourceName: ?string, dataYear: ?int}
     */
    public function block(Place $place): array
    {
        $data = $this->consumption->resolve($place);
        if (null === $data) {
            return self::empty();
        }
        $now = $this->time->now();
        $latest = $this->estimates->findLatestUntil($place, $now);
        // Without an estimate: consumption of the current quarter hour (rounded up to its end)
        $reference = $latest->timestamp ?? $now->setTime(
            (int) $now->format('G'),
            intdiv((int) $now->format('i'), 15) * 15,
        )->modify('+15 minutes');
        $consumptionNow = $this->estimator->kwFor($data, $reference);

        [$start] = $this->time->dayRange($this->time->today());
        $today = [];
        foreach ($this->estimates->findBetween($place, $start, $now->modify('+1 second')) as $estimate) {
            $today[] = [
                'pvKw' => $estimate->estimatedKw,
                'consumptionKw' => $this->estimator->kwFor($data, $estimate->timestamp),
            ];
        }

        $shares = self::shares($latest?->estimatedKw, $consumptionNow, $today);

        return [
            'nowKw' => round($consumptionNow, 1),
            'shareNow' => $shares['shareNow'],
            'shareToday' => $shares['shareToday'],
            'source' => $data->sourceKey,
            'quality' => $data->quality,
            'qualityLabel' => $data->qualityLabel(),
            'sourceName' => $data->sourceName,
            'dataYear' => $data->dataYear,
        ];
    }

    /**
     * @return array{nowKw: null, shareNow: null, shareToday: null, source: null, quality: null, qualityLabel: null, sourceName: null, dataYear: null}
     */
    public static function empty(): array
    {
        return [
            'nowKw' => null,
            'shareNow' => null,
            'shareToday' => null,
            'source' => null,
            'quality' => null,
            'qualityLabel' => null,
            'sourceName' => null,
            'dataYear' => null,
        ];
    }

    /**
     * @param list<array{pvKw: float, consumptionKw: float}> $today
     *
     * @return array{shareNow: ?float, shareToday: ?float}
     */
    public static function shares(?float $pvNowKw, float $consumptionNowKw, array $today): array
    {
        $consumption = array_sum(array_column($today, 'consumptionKw'));

        return [
            'shareNow' => null === $pvNowKw || $consumptionNowKw <= 0 ? null : round($pvNowKw / $consumptionNowKw, 4),
            'shareToday' =>
                [] === $today || $consumption <= 0
                    ? null
                    : round(array_sum(array_column($today, 'pvKw')) / $consumption, 4),
        ];
    }
}
