<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Dto\ScenarioDto;
use App\Consumption\ConsumptionData;
use App\Consumption\ConsumptionResolver;
use App\Entity\Place;
use App\Entity\PvUnit;
use App\Entity\StorageUnit;
use App\Hydro\HydroProvider;
use App\Repository\PvUnitRepository;
use App\Repository\StorageUnitRepository;
use App\Scenario\PlaceReferenceYear;
use App\Scenario\ReferenceYear;
use App\Scenario\WindPowerCurve;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Input of the scenario sliders: reference year series, today's fleet and the assumptions of the simulation
 * (which runs in the browser). The default place uses the checked-in reference year; other places get a cached
 * place reference year and the resolved local/official/estimated annual consumption (or the baseline if none).
 */
final readonly class ScenarioProvider
{
    public function __construct(
        private ReferenceYear $reference,
        private PlaceReferenceYear $placeReferences,
        private PvUnitRepository $pvUnits,
        private StorageUnitRepository $storageUnits,
        private PlaceFleet $fleet,
        private ConsumptionResolver $consumption,
        private ClockInterface $clock,
        private WindPowerCurve $wind,
        #[Autowire('%app.scenario.round_trip_efficiency%')]
        private float $roundTripEfficiency,
        private HydroProvider $hydro,
    ) {}

    public function scenario(Place $place): ?ScenarioDto
    {
        if ($place->isDefault) {
            $default = $this->defaultScenario($place);

            return null === $default ? null : ScenarioDto::fromArray($default);
        }

        $consumption = $this->consumption->resolve($place);
        $defaultReference = $this->reference->load();
        $year = $defaultReference['year'] ?? ((int) $this->clock->now()->format('Y') - 1);
        $reference = $this->placeReferences->load($place, $year, $consumption);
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
        if (null !== $consumption && $consumption->annualMwh() > 0) {
            $consumptionMwh = round($consumption->annualMwh(), 3);
            $scale = $consumptionMwh / $baselineMwh;
            $reference['consumptionKw'] = array_map(static fn(float $value): float => round(
                $value * $scale,
                1,
            ), $reference['consumptionKw']);
            $consumptionSource = $consumption->scenarioSource();
        }

        return ScenarioDto::fromArray([
            'year' => $reference['year'],
            'pvPerKwp' => $reference['pvPerKwp'],
            'consumptionKw' => $reference['consumptionKw'],
            'consumptionMwh' => $consumptionMwh,
            'consumptionSource' => $consumptionSource,
            'consumptionInfo' => self::consumptionInfo($consumption),
            'windPerKw' => $reference['windPerKw'] ?? null,
            'current' => [
                'pvKwp' => $fleet['pv']['installedKwp'],
                'pvUnits' => $fleet['pv']['unitCount'],
                'storageKwh' => $fleet['storage']['capacityKwh'],
                'storageUnits' => $fleet['storage']['unitCount'],
                'hydroKw' => $this->hydro->meanKw($place),
            ],
            'assumptions' => $this->assumptions($reference, $this->hydro->meanKw($place)),
        ]);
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
        $consumption = $this->consumption->resolve($place);
        $hydroKw = $this->hydro->meanKw($place);

        return [
            'year' => $reference['year'],
            'pvPerKwp' => $reference['pvPerKwp'],
            'consumptionKw' => $reference['consumptionKw'],
            'consumptionMwh' => round(array_sum($reference['consumptionKw']) / 1000, 3),
            'consumptionSource' => 'local',
            'consumptionInfo' => self::consumptionInfo($consumption),
            'windPerKw' => $reference['windPerKw'],
            'current' => [
                'pvKwp' => round(array_sum(array_map(static fn(PvUnit $unit): float => $unit->grossKwp, $pv)), 1),
                'pvUnits' => count($pv),
                'storageKwh' => round(
                    array_sum(array_map(static fn(StorageUnit $unit): float => $unit->usableKwh, $storage)),
                    1,
                ),
                'storageUnits' => count($storage),
                // Hydropower has no hourly series: its expected annual yield as a constant band
                'hydroKw' => $hydroKw,
            ],
            'assumptions' => $this->assumptions($reference, $hydroKw),
        ];
    }

    /**
     * @return array{source: string, quality: string, qualityLabel: string, sourceName: string, sourceUrl: ?string, dataYear: ?int, method: ?string}|null
     */
    private static function consumptionInfo(?ConsumptionData $data): ?array
    {
        if (null === $data) {
            return null;
        }

        return [
            'source' => $data->sourceKey,
            'quality' => $data->quality,
            'qualityLabel' => $data->qualityLabel(),
            'sourceName' => $data->sourceName,
            'sourceUrl' => $data->sourceUrl,
            'dataYear' => $data->dataYear,
            'method' => $data->method,
        ];
    }

    /**
     * @return array{roundTripEfficiency: float, strategy: string, gridCharging: bool, wind: array{turbineKw: float, hubHeightM: float, maxTurbines: int, lossFactor: float}|null, hydro: array{fullLoadHours: int, source: string, constant: true}|null}
     */
    private function assumptions(?array $reference, float $hydroKw): array
    {
        $wind = $reference['windPerKw'] ?? null;

        return [
            'roundTripEfficiency' => $this->roundTripEfficiency,
            'strategy' => 'greedy',
            'gridCharging' => false,
            // The imagined wind turbine; null when the reference year has no wind series
            'wind' => null === $wind ? null : $this->wind->assumptions(),
            // Hydropower has no hourly series; share of the expected annual yield as a constant band
            'hydro' => $hydroKw <= 0.0 ? null : [...$this->hydro->assumptions(), 'constant' => true],
        ];
    }
}
