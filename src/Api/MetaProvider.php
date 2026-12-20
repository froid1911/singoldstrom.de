<?php

declare(strict_types=1);

namespace App\Api;

use App\Consumption\ConsumptionResolver;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Estimation\OrientationMapper;
use App\Repository\ImportRunRepository;
use App\Repository\PvUnitRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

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
        private PlaceFleet $fleet,
        #[Autowire('%app.estimation.performance_ratio%')]
        private float $performanceRatio,
        #[Autowire('%app.estimation.fallback_azimuth%')]
        private int $fallbackAzimuth,
        #[Autowire('%app.estimation.fallback_tilt%')]
        private int $fallbackTilt,
        #[Autowire('%app.estimation.tracked_tilt%')]
        private int $trackedTilt,
        #[Autowire('%app.estimation.tracked_factor%')]
        private float $trackedFactor,
        #[Autowire('%app.estimation.green_threshold%')]
        private float $greenThreshold,
        #[Autowire('%app.best_times.weight_renewable%')]
        private float $bestTimesWeightRenewable,
        #[Autowire('%app.best_times.weight_price%')]
        private float $bestTimesWeightPrice,
        #[Autowire('%app.best_times.weight_pv%')]
        private float $bestTimesWeightPv,
        #[Autowire('%app.best_times.window_hours%')]
        private int $bestTimesWindowHours,
        #[Autowire('%app.market.min_priced_share%')]
        private float $marketMinPricedShare,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function meta(Place $place): array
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

        return [
            'place' => $place->toArray(),
            'sources' => [
                [
                    'key' => 'mastr',
                    'name' => 'Marktstammdatenregister',
                    'publisher' => 'Bundesnetzagentur',
                    'url' => 'https://www.marktstammdatenregister.de',
                    'license' => 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
                ],
                [
                    'key' => 'charging',
                    'name' => 'Ladesäulenregister',
                    'publisher' => 'Bundesnetzagentur',
                    'url' => 'https://www.bundesnetzagentur.de/ladesaeulenregister',
                    'license' => 'CC BY 4.0',
                ],
                [
                    'key' => 'open-meteo',
                    'name' => 'Open-Meteo',
                    'publisher' => 'Open-Meteo.com',
                    'url' => 'https://open-meteo.com',
                    'license' => 'CC BY 4.0',
                ],
                [
                    'key' => 'satellite',
                    'name' => 'Satellitendaten EUMETSAT LSA SAF',
                    'publisher' => 'EUMETSAT, über Open-Meteo.com',
                    'url' => 'https://lsa-saf.eumetsat.int',
                    'license' => 'CC BY 4.0 (Open-Meteo)',
                ],
                [
                    'key' => 'energy-charts',
                    'name' => 'Börsenstrompreise und Erneuerbaren-Anteil',
                    'publisher' => 'Bundesnetzagentur | SMARD.de und Fraunhofer ISE, über Energy-Charts',
                    'url' => 'https://www.energy-charts.info',
                    'license' => 'CC BY 4.0',
                ],
                [
                    'key' => 'kba',
                    'name' => 'Pkw mit Elektroantrieb (Gemeinden)',
                    'publisher' => 'Kraftfahrt-Bundesamt',
                    'url' => 'https://www.kba.de',
                    'license' => 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
                ],
                [
                    'key' => 'geonames',
                    'name' => 'GeoNames – Postleitzahlen Deutschland',
                    'publisher' => 'GeoNames',
                    'url' => 'https://www.geonames.org/',
                    'license' => 'CC BY 4.0',
                ],
                [
                    'key' => 'berlin-open-data',
                    'name' => 'Berlin Open Data – Postleitzahlen und Bezirksgrenzen',
                    'publisher' => 'Amt für Statistik Berlin-Brandenburg / GDI Berlin',
                    'url' => 'https://daten.berlin.de',
                    'license' => 'CC BY 3.0 DE',
                ],
                ...(null === $consumption ? [] : $this->consumption->sources($consumption)),
            ],
            'imports' => [
                'mastr' => $this->run(ImportType::Mastr, $place, true),
                'charging' => $this->run(ImportType::Charging, $place, true),
                'irradiance' => $this->run(ImportType::Irradiance, $place),
                'evShare' => $this->run(ImportType::EvShare),
            ],
            'assumptions' => [
                'performanceRatio' => $this->performanceRatio,
                'fallbackAzimuth' => $this->fallbackAzimuth,
                'fallbackTilt' => $this->fallbackTilt,
                'trackedTilt' => $this->trackedTilt,
                'trackedFactor' => $this->trackedFactor,
                'greenThreshold' => $this->greenThreshold,
                'fallbackShare' => $fallbackShare,
                'location' => ['latitude' => $place->latitude, 'longitude' => $place->longitude],
                'consumption' => null === $consumption ? null : $this->consumption->assumptions($consumption),
                'bestTimes' => [
                    'weightRenewable' => $this->bestTimesWeightRenewable,
                    'weightPrice' => $this->bestTimesWeightPrice,
                    'weightPv' => $this->bestTimesWeightPv,
                    'windowHours' => $this->bestTimesWindowHours,
                ],
                'market' => [
                    'minPricedShare' => $this->marketMinPricedShare,
                ],
            ],
        ];
    }

    /**
     * @return array{lastSuccessAt: ?string, lastRunAt: ?string, lastStatus: ?string}
     */
    private function run(ImportType $type, ?Place $place = null, bool $fallbackGlobal = false): array
    {
        if (null !== $place && $fallbackGlobal) {
            $latest = $this->importRuns->findLatestForPlace($type, $place);
            $success = $this->importRuns->findLatestSuccessfulForPlace($type, $place);
        } else {
            $latest = $this->importRuns->findLatest($type, $place);
            $success = $this->importRuns->findLatestSuccessful($type, $place);
        }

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
