<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\GenerationEstimate;
use App\Entity\Place;
use App\Estimation\GenerationEstimator;
use App\Repository\GenerationEstimateRepository;
use DateTimeImmutable;

/**
 * 15-minute series of one local day plus the previous day for comparison.
 */
final readonly class GenerationProvider
{
    public function __construct(
        private GenerationEstimateRepository $estimates,
        private LocalTime $time,
    ) {}

    /**
     * @return array{
     *     date: string,
     *     now: string,
     *     points: list<array{time: string, kw: float, forecast: bool}>,
     *     previous: list<array{time: string, kw: float}>,
     *     totals: array{kwh: float, kwhSoFar: float, previousKwh: float, peakKw: float, peakTime: ?string}
     * }
     */
    public function day(Place $place, DateTimeImmutable $localDay): array
    {
        $now = $this->time->now();
        [$start, $end] = $this->time->dayRange($localDay);
        [$previousStart] = $this->time->dayRange($localDay->modify('-1 day'));

        $today = $this->estimates->findBetween($place, $start, $end);
        $previous = $this->estimates->findBetween($place, $previousStart, $start);

        $points = [];
        $soFar = [];
        $peak = null;
        foreach ($today as $estimate) {
            $forecast = $estimate->timestamp > $now;
            $points[] = [
                'time' => $this->time->format($estimate->timestamp),
                'kw' => $estimate->estimatedKw,
                'forecast' => $forecast,
            ];
            if (!$forecast) {
                $soFar[] = $estimate->estimatedKw;
            }
            if (null === $peak || $estimate->estimatedKw > $peak->estimatedKw) {
                $peak = $estimate;
            }
        }

        return [
            'date' => $localDay->format('Y-m-d'),
            'now' => $this->time->format($now),
            'points' => $points,
            'previous' => array_map(fn(GenerationEstimate $estimate): array => [
                'time' => $this->time->format($estimate->timestamp),
                'kw' => $estimate->estimatedKw,
            ], $previous),
            'totals' => [
                'kwh' => GenerationEstimator::energyKwh(array_column($points, 'kw')),
                'kwhSoFar' => GenerationEstimator::energyKwh($soFar),
                'previousKwh' => GenerationEstimator::energyKwh(array_map(
                    static fn(GenerationEstimate $estimate): float => $estimate->estimatedKw,
                    $previous,
                )),
                'peakKw' => $peak?->estimatedKw ?? 0.0,
                'peakTime' => null === $peak ? null : $this->time->format($peak->timestamp),
            ],
        ];
    }
}
