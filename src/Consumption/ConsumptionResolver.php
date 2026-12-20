<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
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
    /** @var array<string, ConsumptionData|null> */
    private array $cache = [];

    /**
     * @param iterable<ConsumptionSource> $sources
     * @param array<string, mixed> $configuredByPlace
     */
    public function __construct(
        #[AutowireIterator('app.consumption.source')]
        private readonly iterable $sources,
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
        $key = $place->kind->value . ':' . $place->plz;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        $data = $place->isDefault ? $this->defaultData() : $this->configuredData($place);
        if (null === $data) {
            $data = $this->fromSources($place);
        }
        if (null !== $data) {
            $state = $place->isDefault ? $this->defaultState : $place->state;
            $data = self::withState(
                $data,
                $state,
                'Bayern' === $state && $this->hasAssumptionDay($place),
                $this->fetchedAtFor($data->sourceKey),
            );
        }

        return $this->cache[$key] = $data;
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

    private function fromSources(Place $place): ?ConsumptionData
    {
        foreach ($this->sources as $source) {
            try {
                $data = $source->data($place);
            } catch (Throwable $exception) {
                $this->logger->warning('Consumption source {source} for {place} failed: {message}', [
                    'source' => $source::class,
                    'place' => $place->plz,
                    'message' => $exception->getMessage(),
                ]);

                continue;
            }
            if (null !== $data) {
                return $data;
            }
        }

        return null;
    }

    private static function withState(
        ConsumptionData $data,
        ?string $state,
        bool $assumptionDay,
        ?string $fetchedAt,
    ): ConsumptionData {
        return new ConsumptionData(
            householdsMwh: $data->householdsMwh,
            commercialMwh: $data->commercialMwh,
            municipalMwh: $data->municipalMwh,
            dataYear: $data->dataYear,
            sourceKey: $data->sourceKey,
            sourceName: $data->sourceName,
            publisher: $data->publisher,
            sourceUrl: $data->sourceUrl,
            license: $data->license,
            quality: $data->quality,
            reportRenewableShare: $data->reportRenewableShare,
            commercialBandShare: $data->commercialBandShare,
            population: $data->population,
            method: $data->method,
            state: $state,
            unreportedSectors: $data->unreportedSectors,
            estimatedSectors: $data->estimatedSectors,
            assumptionDay: $assumptionDay,
            fetchedAt: $fetchedAt,
        );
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
        $cachePrefix = match ($sourceKey) {
            'berlin-open-data' => 'berlin-wfs',
            'frankfurt-open-data' => 'frankfurt',
            'stuttgart-open-data' => 'stuttgart',
            'hamburg-energy-balance' => 'hamburg',
            'uba-komet' => 'komet',
            'wuerzburg-mfn' => 'wuerzburg-',
            'rlp-energieatlas' => 'rlp-',
            default => null,
        };

        return null === $cachePrefix ? null : $this->consumptionCache->latestFetchedAt($cachePrefix);
    }
}
