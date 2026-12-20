<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceMunicipalityResolver;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Nationwide fallback: population (Destatis GV-ISys) times a documented electricity benchmark per inhabitant.
 * Only used when no local/state/KomET source exists; the result is always marked as an estimate.
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class EstimateConsumptionProvider implements ConsumptionSource
{
    public function __construct(
        private PopulationRepository $population,
        private PlaceMunicipalityResolver $municipalities,
        #[Autowire('%app.consumption.estimate.kwh_per_capita%')]
        private float $kwhPerCapita,
        #[Autowire('%app.consumption.estimate.data_year%')]
        private int $dataYear,
        #[Autowire('%app.consumption.estimate.household_share%')]
        private float $householdShare,
        #[Autowire('%app.consumption.estimate.commercial_share%')]
        private float $commercialShare,
        #[Autowire('%app.consumption.estimate.municipal_share%')]
        private float $municipalShare,
        #[Autowire('%app.consumption.commercial_band_share%')]
        private float $commercialBandShare,
        #[Autowire('%app.consumption.estimate.source_title%')]
        private string $sourceTitle,
        #[Autowire('%app.consumption.estimate.source_url%')]
        private string $sourceUrl,
    ) {}

    #[Override]
    public function descriptor(): ConsumptionSourceDescriptor
    {
        return new ConsumptionSourceDescriptor(
            key: 'estimate',
            name: 'Einwohner-Schätzung',
            publisher: 'Eigene Schätzung; Bevölkerung: Statistisches Bundesamt (Destatis)',
            url: $this->sourceUrl,
            license: 'CC BY 4.0 (eigene Schätzung); Bevölkerungsdaten: © Statistisches Bundesamt (Destatis) mit Quellenangabe',
            priority: -100,
            cachePrefix: null,
            maxAgeDays: null,
            scope: new PlaceScope(),
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        if ($place->isDefault) {
            return null;
        }
        $ags = $this->municipalities->resolve($place);
        $population = $this->population->find($place, $ags);
        if (null === $population) {
            return null;
        }
        $totalMwh = ($population['population'] * $this->kwhPerCapita) / 1000.0;
        $households = $totalMwh * $this->householdShare;
        $commercial = $totalMwh * $this->commercialShare;
        $municipal = $totalMwh * $this->municipalShare;

        return new ConsumptionData(
            householdsMwh: $households,
            commercialMwh: $commercial,
            municipalMwh: $municipal,
            dataYear: $this->dataYear,
            sourceKey: 'estimate',
            sourceName: sprintf('Schätzung aus Einwohnerzahl × %s kWh/Kopf', number_format(
                $this->kwhPerCapita,
                0,
                ',',
                '.',
            )),
            publisher: 'Eigene Schätzung; Bevölkerung: Statistisches Bundesamt (Destatis)',
            sourceUrl: $this->sourceUrl,
            license: 'CC BY 4.0 (eigene Schätzung); Bevölkerungsdaten: © Statistisches Bundesamt (Destatis) mit Quellenangabe',
            quality: ConsumptionData::QUALITY_ESTIMATED,
            commercialBandShare: $this->commercialBandShare,
            population: $population['population'],
            estimatedSectors: ['households', 'commercial', 'municipal'],
            method: sprintf(
                '%s (Einwohnerzahl %s × %s kWh/Kopf und Jahr; Aufteilung Haushalte/Gewerbe/Kommune %d/%d/%d %%; %s)',
                $population['name'],
                number_format($population['population'], 0, ',', '.'),
                number_format($this->kwhPerCapita, 0, ',', '.'),
                round($this->householdShare * 100),
                round($this->commercialShare * 100),
                round($this->municipalShare * 100),
                $this->sourceTitle,
            ),
        );
    }
}
