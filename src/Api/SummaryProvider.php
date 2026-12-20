<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Place;
use App\Monitoring\AdminNotifier;
use App\Monitoring\DataHealth;
use App\Repository\GenerationEstimateRepository;
use App\Repository\PvUnitRepository;
use App\Repository\StorageUnitRepository;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Key figures for the dashboard header and KPI row.
 */
final readonly class SummaryProvider
{
    public function __construct(
        private PvUnitRepository $pvUnits,
        private StorageUnitRepository $storageUnits,
        private GenerationEstimateRepository $estimates,
        private GenerationProvider $generation,
        private ConsumptionProvider $consumption,
        private ChargingProvider $charging,
        private DataHealth $health,
        private AdminNotifier $notifier,
        private PlaceFleet $fleet,
        private LocalTime $time,
        #[Autowire('%app.estimation.green_threshold%')]
        private float $greenThreshold,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Place $place): array
    {
        $year = (int) $this->time->now()->format('Y');
        $fleet = $this->fleet->totals($place, $year) ?? $this->unitTotals($place, $year);

        return [
            'pv' => $fleet['pv'],
            'storage' => $fleet['storage'],
            'charging' => $this->charging->summary($place, $year),
            'live' => $this->live($place),
            'consumption' => $this->consumption($place),
            'dataStatus' => $this->dataStatus($place),
            'year' => $year,
        ];
    }

    /**
     * @return array{pv: array{installedKwp: float, unitCount: int, addedKwpThisYear: float, addedUnitsThisYear: int}, storage: array{capacityKwh: float, unitCount: int, addedKwhThisYear: float, addedUnitsThisYear: int}}
     */
    private function unitTotals(Place $place, int $year): array
    {
        $pv = $this->pvUnits->findOperating($place);
        $storage = $this->storageUnits->findOperating($place);
        $addedThisYear = array_filter(
            $pv,
            static fn($unit): bool => (int) $unit->commissionedAt?->format('Y') === $year,
        );
        $storageThisYear = array_filter(
            $storage,
            static fn($unit): bool => (int) $unit->commissionedAt?->format('Y') === $year,
        );

        return [
            'pv' => [
                'installedKwp' => round(array_sum(array_map(static fn($unit): float => $unit->grossKwp, $pv)), 1),
                'unitCount' => count($pv),
                'addedKwpThisYear' => round(
                    array_sum(array_map(static fn($unit): float => $unit->grossKwp, $addedThisYear)),
                    1,
                ),
                'addedUnitsThisYear' => count($addedThisYear),
            ],
            'storage' => [
                'capacityKwh' => round(array_sum(array_map(static fn($unit): float => $unit->usableKwh, $storage)), 1),
                'unitCount' => count($storage),
                'addedKwhThisYear' => round(
                    array_sum(array_map(static fn($unit): float => $unit->usableKwh, $storageThisYear)),
                    1,
                ),
                'addedUnitsThisYear' => count($storageThisYear),
            ],
        ];
    }

    /**
     * A broken or missing load profile file must not take the summary (and with it the cron watchdog) down.
     *
     * @return array{nowKw: ?float, shareNow: ?float, shareToday: ?float, source: ?string, quality: ?string, qualityLabel: ?string, sourceName: ?string, dataYear: ?int}
     */
    private function consumption(Place $place): array
    {
        try {
            return $this->consumption->block($place);
        } catch (RuntimeException) {
            return ConsumptionProvider::empty();
        }
    }

    /**
     * @return array{currentKw: float, timestamp: ?string, todayKwhSoFar: float, todayKwhForecast: float, yesterdayKwh: float, peakKwToday: float, greenCharging: bool}
     */
    private function live(Place $place): array
    {
        $now = $this->time->now();
        $latest = $this->estimates->findLatestUntil($place, $now);
        $today = $this->generation->day($place, $this->time->today());
        $currentKw = $latest?->estimatedKw ?? 0.0;
        $peak = $today['totals']['peakKw'];

        return [
            'currentKw' => $currentKw,
            'timestamp' => null === $latest ? null : $this->time->format($latest->timestamp),
            'todayKwhSoFar' => $today['totals']['kwhSoFar'],
            'todayKwhForecast' => $today['totals']['kwh'],
            'yesterdayKwh' => $today['totals']['previousKwh'],
            'peakKwToday' => $peak,
            'greenCharging' => $peak > 0 && $currentKw > 0 && ($currentKw / $peak) >= $this->greenThreshold,
        ];
    }

    /**
     * @return array{stale: bool, problems: list<string>}
     */
    private function dataStatus(Place $place): array
    {
        $problems = $this->health->problems($place);
        // The summary is requested regularly, so it doubles as the watchdog for a dead cron
        if ($place->isDefault) {
            $this->notifier->notifyStale($problems);
        }

        return ['stale' => [] !== $problems, 'problems' => $problems];
    }
}
