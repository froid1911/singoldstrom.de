<?php

declare(strict_types=1);

namespace App\Wind;

use App\Api\LocalTime;
use App\Consumption\ConsumptionEstimator;
use App\Consumption\ConsumptionResolver;
use App\Entity\Place;
use App\Enum\EnergyCarrier;
use App\Repository\GenerationUnitRepository;
use App\Repository\WindHourRepository;
use App\Scenario\WindPowerCurve;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Local wind estimate: MaStR wind capacity in the place times the generic turbine curve at the forecast wind speed.
 * A clearly marked estimate, not measured generation. Without wind units there is nothing to estimate.
 */
final readonly class WindProvider
{
    public function __construct(
        private GenerationUnitRepository $generationUnits,
        private WindHourRepository $rows,
        private WindPowerCurve $curve,
        private ConsumptionEstimator $consumption,
        private ConsumptionResolver $consumptionResolver,
        private LocalTime $time,
        private WindForecastUpdater $updater,
        #[Autowire('%app.wind.max_age_minutes%')]
        private int $maxAgeMinutes,
        #[Autowire('%app.wind.source_label%')]
        private string $sourceLabel,
        #[Autowire('%app.wind.license%')]
        private string $license,
        private LoggerInterface $logger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function wind(Place $place): array
    {
        $units = array_values(array_filter(
            $this->generationUnits->findOperating($place),
            static fn(\App\Entity\GenerationUnit $unit): bool => EnergyCarrier::Wind === $unit->carrier,
        ));
        $capacity = array_sum(array_map(static fn(\App\Entity\GenerationUnit $unit): float => $unit->grossKw > 0.0
            ? $unit->grossKw
            : $unit->netKw, $units));
        if ([] === $units || $capacity <= 0.0) {
            return $this->empty($place);
        }

        try {
            $this->updater->updateIfDue($place);
        } catch (Throwable $exception) {
            // A failed forecast fetch must not hide old values or break the dashboard.
            $this->logger->warning('Wind forecast update failed: {message}', ['message' => $exception->getMessage()]);
        }
        $now = $this->time->now();
        $latest = $this->rows->latest($place, $now);
        $asOf = null;
        $share = null;
        $nowKw = null;
        if (null !== $latest && ($now->getTimestamp() - $latest['at']->getTimestamp()) <= ($this->maxAgeMinutes * 60)) {
            $asOf = $latest['at'];
            $share = $this->curve->perKw($latest['speedMs']);
            $nowKw = $capacity * $share;
        }
        $points = $this->dayPoints($place, $capacity);
        $kwh = 0.0;
        foreach ($points as $point) {
            $kwh += $point['kw']; // one hourly point
        }

        return [
            'capacityKw' => round($capacity, 1),
            'units' => count($units),
            'nowKw' => null === $nowKw ? null : round($nowKw, 1),
            'shareOfCapacity' => null === $share ? null : round($share, 3),
            'consumptionShare' =>
                null === $nowKw || null === $asOf ? null : $this->consumptionShare($place, $nowKw, $asOf),
            'asOf' => null === $asOf ? null : $this->time->format($asOf),
            'day' => [
                'date' => $this->time->today()->format('Y-m-d'),
                'points' => $points,
                'kwhSoFar' => round($kwh, 1),
            ],
            'assumptions' => [
                'curve' => $this->curve->parameters(),
                'dataHeightM' => 100,
                'maxAgeMinutes' => $this->maxAgeMinutes,
                'source' => $this->sourceLabel,
                'license' => $this->license,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function empty(Place $place): array
    {
        return [
            'capacityKw' => 0.0,
            'units' => 0,
            'nowKw' => null,
            'shareOfCapacity' => null,
            'consumptionShare' => null,
            'asOf' => null,
            'day' => [
                'date' => $this->time->today()->format('Y-m-d'),
                'points' => [],
                'kwhSoFar' => 0.0,
            ],
            'assumptions' => [
                'curve' => $this->curve->parameters(),
                'dataHeightM' => 100,
                'maxAgeMinutes' => $this->maxAgeMinutes,
                'source' => $this->sourceLabel,
                'license' => $this->license,
            ],
        ];
    }

    /**
     * @return list<array{time: string, kw: float}>
     */
    private function dayPoints(Place $place, float $capacity): array
    {
        [$start] = $this->time->dayRange($this->time->today());
        $end = $this->time->now()->modify('+1 second');
        $speeds = $this->rows->speeds($place, $start, $end);
        $points = [];
        foreach ($speeds as $timestamp => $speed) {
            $points[] = [
                'time' => $this->time->format(new DateTimeImmutable('@' . $timestamp)),
                'kw' => round($capacity * $this->curve->perKw($speed), 1),
            ];
        }

        return $points;
    }

    private function consumptionShare(Place $place, float $nowKw, DateTimeImmutable $asOf): ?float
    {
        $data = $this->consumptionResolver->resolve($place);
        if (null === $data) {
            return null;
        }
        $consumption = $this->consumption->kwFor($data, $asOf);

        return $consumption <= 0.0 ? null : round($nowKw / $consumption, 4);
    }
}
