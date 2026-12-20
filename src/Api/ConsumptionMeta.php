<?php

declare(strict_types=1);

namespace App\Api;

use App\Consumption\ConsumptionData;
use App\Consumption\PopulationFile;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Sources and assumptions of the consumption estimate (part of /api/meta). Works for local/city/state sources
 * as well as for the nationwide population-based estimate.
 */
final readonly class ConsumptionMeta
{
    public function __construct(
        private PopulationFile $population,
        #[Autowire('%app.consumption.commercial_band_share%')]
        private float $defaultBandShare,
        private ClockInterface $clock,
        /** @var array<string, int|string> */
        #[Autowire('%app.consumption.cache_ttl_days%')]
        private array $cacheTtlDays = [],
    ) {}

    /**
     * @return list<array{key: string, name: string, publisher: string, url: string, license: string}>
     */
    public function sources(ConsumptionData $data): array
    {
        $sources = [
            [
                'key' => 'consumption',
                'name' => null === $data->dataYear
                    ? 'Stromverbrauch (' . $data->qualityLabel() . ')'
                    : 'Stromverbrauch (Datenstand ' . $data->dataYear . ')',
                'publisher' => $data->publisher,
                'url' => $data->sourceUrl ?? '',
                'license' => $data->license,
            ],
            [
                'key' => 'load-profiles',
                'name' => 'Standardlastprofile Strom 2025 (H25, G25)',
                'publisher' => 'BDEW',
                'url' => 'https://www.bdew.de/energie/standardlastprofile-strom/',
                'license' => 'Nutzung freigegeben',
            ],
        ];
        if (null !== $data->population) {
            $population = $this->population->source();
            if (null !== $population) {
                $sources[] = [
                    'key' => 'population',
                    'name' => $population['name'],
                    'publisher' => $population['publisher'],
                    'url' => $population['url'],
                    'license' => $population['license'],
                ];
            }
        }

        return $sources;
    }

    /**
     * @return array<string, float|int|string|bool|null|list<string>>
     */
    public function assumptions(ConsumptionData $data): array
    {
        return [
            'householdsMwh' => round($data->householdsMwh, 1),
            'commercialMwh' => round($data->commercialMwh, 1),
            'municipalMwh' => round($data->municipalMwh, 1),
            'annualMwh' => round($data->annualMwh(), 1),
            'commercialBandShare' => $data->commercialBandShare ?? $this->defaultBandShare,
            'dataYear' => $data->dataYear,
            'reportRenewableShare' => $data->reportRenewableShare,
            'source' => $data->sourceKey,
            'quality' => $data->quality,
            'qualityLabel' => $data->qualityLabel(),
            'sourceName' => $data->sourceName,
            'publisher' => $data->publisher,
            'sourceUrl' => $data->sourceUrl,
            'license' => $data->license,
            'method' => $data->method,
            'population' => $data->population,
            'unreportedSectors' => $data->unreportedSectors,
            'estimatedSectors' => $data->estimatedSectors,
            'fetchedAt' => $data->fetchedAt,
            'cacheStale' => $this->cacheStale($data),
        ];
    }

    private function cacheStale(ConsumptionData $data): ?bool
    {
        $configured = $this->cacheTtlDays[$data->sourceKey] ?? null;
        if (!is_int($configured) && !is_string($configured) || null === $data->fetchedAt) {
            return null;
        }
        $maxAgeDays = (int) $configured;
        $timestamp = strtotime($data->fetchedAt);
        if (false === $timestamp) {
            return true;
        }

        return $timestamp < ($this->clock->now()->getTimestamp() - ($maxAgeDays * 86400));
    }
}
