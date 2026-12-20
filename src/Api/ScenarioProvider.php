<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Place;
use App\Entity\PvUnit;
use App\Entity\StorageUnit;
use App\Repository\PvUnitRepository;
use App\Repository\StorageUnitRepository;
use App\Scenario\PlaceReferenceYear;
use App\Scenario\ReferenceYear;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Input of the scenario sliders: reference year series, today's fleet and the assumptions of the simulation
 * (which runs in the browser). The default place uses the checked-in reference year and its local consumption;
 * other places get a cached place reference year and either a configured annual consumption or a baseline that the
 * user can adjust in the frontend.
 */
final readonly class ScenarioProvider
{
    /**
     * @param array<string, mixed> $consumptionByPlace annual MWh keyed by postal code or area key
     */
    public function __construct(
        private ReferenceYear $reference,
        private PlaceReferenceYear $placeReferences,
        private PvUnitRepository $pvUnits,
        private StorageUnitRepository $storageUnits,
        private PlaceFleet $fleet,
        private ClockInterface $clock,
        #[Autowire('%app.scenario.consumption_mwh%')]
        private array $consumptionByPlace,
        #[Autowire('%app.scenario.round_trip_efficiency%')]
        private float $roundTripEfficiency,
    ) {}

    /**
     * @return array<string, mixed>|null null without a usable reference year or fleet data
     */
    public function scenario(Place $place): ?array
    {
        if ($place->isDefault) {
            return $this->defaultScenario($place);
        }

        $defaultReference = $this->reference->load();
        $year = $defaultReference['year'] ?? ((int) $this->clock->now()->format('Y') - 1);
        $reference = $this->placeReferences->load($place, $year);
        if (null === $reference) {
            return null;
        }
        $fleet = $this->fleet->totals($place, (int) $this->clock->now()->format('Y'));
        if (null === $fleet) {
            return null;
        }

        $baselineMwh = round(array_sum($reference['consumptionKw']) / 1000, 3);
        if ($baselineMwh <= 0) {
            return null;
        }
        $consumptionSource = 'missing';
        $consumptionMwh = $baselineMwh;
        $configured = $this->consumptionByPlace[$place->plz] ?? null;
        if (is_numeric($configured) && (float) $configured > 0) {
            $consumptionMwh = round((float) $configured, 3);
            $scale = $consumptionMwh / $baselineMwh;
            $reference['consumptionKw'] = array_map(static fn(float $value): float => round(
                $value * $scale,
                1,
            ), $reference['consumptionKw']);
            $consumptionSource = 'configured';
        }

        return [
            'year' => $reference['year'],
            'pvPerKwp' => $reference['pvPerKwp'],
            'consumptionKw' => $reference['consumptionKw'],
            'consumptionMwh' => $consumptionMwh,
            'consumptionSource' => $consumptionSource,
            'current' => [
                'pvKwp' => $fleet['pv']['installedKwp'],
                'pvUnits' => $fleet['pv']['unitCount'],
                'storageKwh' => $fleet['storage']['capacityKwh'],
                'storageUnits' => $fleet['storage']['unitCount'],
            ],
            'assumptions' => $this->assumptions(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function defaultScenario(Place $place): ?array
    {
        $reference = $this->reference->load();
        if (null === $reference) {
            return null;
        }
        $pv = $this->pvUnits->findOperating($place);
        $storage = $this->storageUnits->findOperating($place);

        return [
            'year' => $reference['year'],
            'pvPerKwp' => $reference['pvPerKwp'],
            'consumptionKw' => $reference['consumptionKw'],
            'consumptionMwh' => round(array_sum($reference['consumptionKw']) / 1000, 3),
            'consumptionSource' => 'local',
            'current' => [
                'pvKwp' => round(array_sum(array_map(static fn(PvUnit $unit): float => $unit->grossKwp, $pv)), 1),
                'pvUnits' => count($pv),
                'storageKwh' => round(
                    array_sum(array_map(static fn(StorageUnit $unit): float => $unit->usableKwh, $storage)),
                    1,
                ),
                'storageUnits' => count($storage),
            ],
            'assumptions' => $this->assumptions(),
        ];
    }

    /**
     * @return array{roundTripEfficiency: float, strategy: string, gridCharging: bool}
     */
    private function assumptions(): array
    {
        return [
            'roundTripEfficiency' => $this->roundTripEfficiency,
            'strategy' => 'greedy',
            'gridCharging' => false,
        ];
    }
}
