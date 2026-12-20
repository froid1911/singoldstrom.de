<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Entity\HydroGauge;
use App\Repository\HydroGaugeRepository;

/**
 * Resolves configured HND gauges and dynamically discovered PEGELONLINE/GloFAS gauges into one metadata view.
 *
 * @phpstan-type GaugeMeta array{key: string, name: string, river: string, designFlowM3s: ?float, source: string, resolution: string}
 */
final readonly class HydroGaugeCatalog
{
    public function __construct(
        private HydroConfig $config,
        private HydroGaugeRepository $dynamic,
    ) {}

    /**
     * @return GaugeMeta|null
     */
    public function gauge(string $key): ?array
    {
        $configured = $this->config->gaugeMeta($key);
        if (null !== $configured) {
            return [
                'key' => $key,
                'name' => $configured['name'],
                'river' => $configured['river'],
                'designFlowM3s' => $configured['designFlowM3s'],
                'source' => HydroGauge::SOURCE_HND,
                'resolution' => HydroGauge::RESOLUTION_QUARTER_HOUR,
            ];
        }
        $row = $this->dynamic->findByKey($key);
        if (null === $row) {
            return null;
        }

        return [
            'key' => $row->gaugeKey,
            'name' => $row->name,
            'river' => $row->river,
            'designFlowM3s' => $row->designFlowM3s,
            'source' => $row->source,
            'resolution' => $row->resolution,
        ];
    }

    public function designFlow(string $key): ?float
    {
        $configured = $this->config->designFlow($key);
        if (null !== $configured) {
            return $configured;
        }

        return $this->dynamic->findByKey($key)?->designFlowM3s;
    }

    /**
     * @return array{key: string, name: string, river: string, designFlowM3s: ?float}|null
     */
    public function assumption(string $key): ?array
    {
        $gauge = $this->gauge($key);

        return (
            null === $gauge
                ? null
                : [
                    'key' => $gauge['key'],
                    'name' => $gauge['name'],
                    'river' => $gauge['river'],
                    'designFlowM3s' => $gauge['designFlowM3s'],
                ]
        );
    }

    public function maxAgeMinutes(string $key): int
    {
        $row = $this->config->gaugeMeta($key) === null ? $this->dynamic->findByKey($key) : null;

        return HydroGauge::SOURCE_GLOFAS === $row?->source
            ? $this->config->modelledMaxAgeMinutes
            : $this->config->maxAgeMinutes;
    }

    /**
     * @param list<string> $gauges
     * @param array{fullLoadHours: int, source: string, calibrationYears: int, maxAgeMinutes: int, gauges: list<array{key: string, name: string, river: string, designFlowM3s: ?float}>} $assumptions
     *
     * @return array{fullLoadHours: int, source: string, calibrationYears: int, maxAgeMinutes: int, gauges: list<array{key: string, name: string, river: string, designFlowM3s: ?float}>}
     */
    public function assumptions(array $gauges, array $assumptions): array
    {
        $rows = [];
        foreach ($gauges as $key) {
            $row = $this->assumption($key);
            if (null !== $row) {
                $rows[] = $row;
            }
        }
        $assumptions['gauges'] = $rows;

        return $assumptions;
    }
}
