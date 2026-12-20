<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Dto\MetaDto;
use App\Consumption\ConsumptionResolver;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Estimation\OrientationMapper;
use App\Hydro\HydroConfig;
use App\Repository\ImportRunRepository;
use App\Repository\PvUnitRepository;
use App\Source\SourceRegistry;

/**
 * Sources, licences, data status and the assumptions of the estimate (shown on /ueber).
 */
final readonly class MetaProvider
{
    public function __construct(
        private ImportRunRepository $importRuns,
        private PvUnitRepository $pvUnits,
        private OrientationMapper $mapper,
        private LocalTime $time,
        private ConsumptionMeta $consumption,
        private ConsumptionResolver $consumptionResolver,
        private SourceCatalog $catalog,
        private SourceRegistry $sources,
        private PlaceFleet $fleet,
        private MetaAssumptions $assumptions,
        private EquivalentsMeta $equivalents,
        private ScenarioAssumptions $scenarioAssumptions,
        private Co2Factor $co2,
        private HydroConfig $hydro,
    ) {}

    public function meta(Place $place): MetaDto
    {
        $consumption = $this->consumptionResolver->resolve($place);
        $fallbackShare = $this->fleet->fallbackShare($place);
        if (null === $fallbackShare) {
            $operating = $this->pvUnits->findOperating($place);
            $total = 0.0;
            $fallback = 0.0;
            foreach ($operating as $unit) {
                $total += $unit->grossKwp;
                if ($this->mapper->isFallback($unit->orientation, $unit->tilt)) {
                    $fallback += $unit->grossKwp;
                }
            }
            $fallbackShare = $total > 0 ? round($fallback / $total, 4) : 0.0;
        }
        $imports = [];
        foreach ($this->sources->metaImports() as $source) {
            if (null === $source->importType) {
                continue;
            }
            $imports[$source->key] = match (true) {
                !$source->metaImportPlace => $this->runGlobal($source->importType),
                $source->metaImportPlaceFallback => $this->runPlaceWithFallback(
                    $source->importType,
                    $place,
                    $source->nationwideFirst(),
                ),
                default => $this->runPlace($source->importType, $place),
            };
        }

        return MetaDto::fromArray([
            'place' => $place->toArray(),
            'sources' => [
                ...$this->catalog->globalSources(),
                ...(null === $consumption ? [] : $this->consumption->sources($consumption)),
            ],
            'imports' => $imports,
            'assumptions' => [
                'performanceRatio' => $this->assumptions->performanceRatio,
                'fallbackAzimuth' => $this->assumptions->fallbackAzimuth,
                'fallbackTilt' => $this->assumptions->fallbackTilt,
                'trackedTilt' => $this->assumptions->trackedTilt,
                'trackedFactor' => $this->assumptions->trackedFactor,
                'greenThreshold' => $this->assumptions->greenThreshold,
                'fallbackShare' => $fallbackShare,
                'location' => ['latitude' => $place->latitude, 'longitude' => $place->longitude],
                'consumption' => null === $consumption ? null : $this->consumption->assumptions($consumption),
                'hydro' => $this->hydro->assumptions(),
                'bestTimes' => $this->assumptions->bestTimes(),
                'market' => $this->assumptions->market(),
                'scenario' => $this->scenarioAssumptions->assumptions(),
            ],
            'equivalents' => $this->equivalents->equivalents(),
            'co2' => $this->co2->meta(),
        ]);
    }

    /**
     * @return array{lastSuccessAt: ?string, lastRunAt: ?string, lastStatus: ?string}
     */
    private function runGlobal(string $type): array
    {
        return $this->runResult($this->importRuns->findLatest($type), $this->importRuns->findLatestSuccessful($type));
    }

    /**
     * @return array{lastSuccessAt: ?string, lastRunAt: ?string, lastStatus: ?string}
     */
    private function runPlace(string $type, Place $place): array
    {
        return $this->runResult(
            $this->importRuns->findLatest($type, $place),
            $this->importRuns->findLatestSuccessful($type, $place),
        );
    }

    /**
     * @return array{lastSuccessAt: ?string, lastRunAt: ?string, lastStatus: ?string}
     */
    private function runPlaceWithFallback(string $type, Place $place, bool $nationwideFirst): array
    {
        return $this->runResult(
            $this->importRuns->findLatestForPlace($type, $place, $nationwideFirst),
            $this->importRuns->findLatestSuccessfulForPlace($type, $place, $nationwideFirst),
        );
    }

    /**
     * @return array{lastSuccessAt: ?string, lastRunAt: ?string, lastStatus: ?string}
     */
    private function runResult(?ImportRun $latest, ?ImportRun $success): array
    {
        return [
            'lastSuccessAt' => $this->date($success),
            'lastRunAt' => $this->date($latest),
            'lastStatus' => $latest?->status->value,
        ];
    }

    private function date(?ImportRun $run): ?string
    {
        if (null === $run) {
            return null;
        }

        return $this->time->format($run->finishedAt ?? $run->startedAt);
    }
}
