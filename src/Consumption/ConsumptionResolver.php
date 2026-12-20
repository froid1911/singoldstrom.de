<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Resolves annual electricity consumption for a place. Precedence:
 * 1. default place configuration (Schwabmünchen local plan),
 * 2. explicit `app.scenario.consumption_mwh` override,
 * 3. tagged real sources (Berlin WFS, Frankfurt, Stuttgart, Hamburg, Würzburg, RLP, UBA KomET),
 * 4. nationwide population-based estimate.
 */
final class ConsumptionResolver
{
    /** @var array<string, ConsumptionResolution> */
    private array $cache = [];

    /**
     * @param array<string, mixed> $configuredByPlace
     */
    public function __construct(
        private readonly ConsumptionSourceRegistry $sources,
        #[Autowire('%app.consumption.households_mwh%')]
        private readonly float $householdsMwh,
        #[Autowire('%app.consumption.commercial_mwh%')]
        private readonly float $commercialMwh,
        #[Autowire('%app.consumption.municipal_mwh%')]
        private readonly float $municipalMwh,
        #[Autowire('%app.consumption.commercial_band_share%')]
        private readonly float $commercialBandShare,
        #[Autowire('%app.consumption.data_year%')]
        private readonly int $dataYear,
        #[Autowire('%app.consumption.report_renewable_share%')]
        private readonly float $reportRenewableShare,
        #[Autowire('%app.consumption.source_title%')]
        private readonly string $sourceTitle,
        #[Autowire('%app.consumption.source_url%')]
        private readonly string $sourceUrl,
        #[Autowire('%app.scenario.consumption_mwh%')]
        private readonly array $configuredByPlace,
        #[Autowire('%app.consumption.estimate.household_share%')]
        private readonly float $estimateHouseholdShare,
        #[Autowire('%app.consumption.estimate.commercial_share%')]
        private readonly float $estimateCommercialShare,
        #[Autowire('%app.consumption.estimate.municipal_share%')]
        private readonly float $estimateMunicipalShare,
        private readonly LoggerInterface $logger,
        private readonly ConsumptionCacheIndex $consumptionCache,
        #[Autowire('%app.city.state%')]
        private readonly string $defaultState = 'Bayern',
        /** @var list<string> */
        #[Autowire('%app.holidays.assumption_places%')]
        private readonly array $assumptionPlaces = [],
    ) {}

    public function resolve(Place $place): ?ConsumptionData
    {
        return $this->resolveResult($place)->data;
    }

    public function resolveResult(Place $place): ConsumptionResolution
    {
        $key = $place->kind->value . ':' . $place->plz;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        $data = $place->isDefault ? $this->defaultData() : $this->configuredData($place);
        $failedSources = [];
        if (null === $data) {
            $resolution = $this->fromSources($place);
            $data = $resolution->data;
            $failedSources = $resolution->failedSources;
        }
        if (null !== $data) {
            $state = $place->isDefault ? $this->defaultState : $place->state;
            $data = $data->withContext(
                $state,
                'Bayern' === $state && $this->hasAssumptionDay($place),
                $this->fetchedAtFor($data->sourceKey),
            );
        }

        return $this->cache[$key] = new ConsumptionResolution($data, $failedSources);
    }

    private function defaultData(): ConsumptionData
    {
        return new ConsumptionData(
            householdsMwh: $this->householdsMwh,
            commercialMwh: $this->commercialMwh,
            municipalMwh: $this->municipalMwh,
            dataYear: $this->dataYear,
            sourceKey: 'schwabmuenchen',
            sourceName: 'Energienutzungsplan Lech-Wertach',
            publisher: $this->sourceTitle,
            sourceUrl: $this->sourceUrl,
            license: 'Veröffentlichung der Stadt Schwabmünchen',
            quality: ConsumptionData::QUALITY_LOCAL,
            reportRenewableShare: $this->reportRenewableShare,
            commercialBandShare: $this->commercialBandShare,
        );
    }

    private function configuredData(Place $place): ?ConsumptionData
    {
        $configured = $this->configuredByPlace[$place->plz] ?? null;
        if (!is_numeric($configured) || (float) $configured <= 0) {
            return null;
        }
        $total = (float) $configured;

        return new ConsumptionData(
            householdsMwh: $total * $this->estimateHouseholdShare,
            commercialMwh: $total * $this->estimateCommercialShare,
            municipalMwh: $total * $this->estimateMunicipalShare,
            dataYear: null,
            sourceKey: 'configured',
            sourceName: 'Konfigurierter Jahresverbrauch',
            publisher: 'Projektkonfiguration (app.scenario.consumption_mwh)',
            sourceUrl: null,
            license: 'Eigene Festlegung',
            quality: ConsumptionData::QUALITY_CONFIGURED,
            commercialBandShare: $this->commercialBandShare,
            estimatedSectors: ['households', 'commercial', 'municipal'],
            method: sprintf(
                'Jahresverbrauch für %s in der Projektkonfiguration hinterlegt; Aufteilung Haushalte/Gewerbe/Kommune %d/%d/%d %%.',
                $place->displayName(),
                round($this->estimateHouseholdShare * 100),
                round($this->estimateCommercialShare * 100),
                round($this->estimateMunicipalShare * 100),
            ),
        );
    }

    private function fromSources(Place $place): ConsumptionResolution
    {
        $failedSources = [];
        foreach ($this->sources->forPlace($place) as $source) {
            try {
                $data = $source->data($place);
            } catch (Throwable $exception) {
                $failedSources[] = $source::class;
                $this->logger->warning('Consumption source {source} for {place} failed: {message}', [
                    'source' => $source::class,
                    'place' => $place->plz,
                    'message' => $exception->getMessage(),
                ]);

                continue;
            }
            if (null !== $data) {
                return new ConsumptionResolution($data);
            }
        }

        return new ConsumptionResolution(null, $failedSources);
    }

    private function hasAssumptionDay(Place $place): bool
    {
        return (
            in_array($place->municipalityKey ?? '', $this->assumptionPlaces, true)
            || in_array($place->plz, $this->assumptionPlaces, true)
        );
    }

    private function fetchedAtFor(string $sourceKey): ?string
    {
        if (in_array($sourceKey, ['schwabmuenchen', 'configured', 'estimate'], true)) {
            return null;
        }
        $cachePrefix = $this->sources->descriptor($sourceKey)?->cachePrefix;

        return null === $cachePrefix ? null : $this->consumptionCache->latestFetchedAt($cachePrefix);
    }
}
