<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Api\LocalTime;
use App\Repository\RiverFlowRepository;
use DateTimeImmutable;

/**
 * Newest value per river gauge in use.
 *
 * @phpstan-type Latest array<string, array{at: DateTimeImmutable, flowM3s: float}|null>
 */
final readonly class HydroGaugeReadings
{
    public function __construct(
        private RiverFlowRepository $rows,
        private HydroConfig $config,
        private LocalTime $time,
        private ?HydroGaugeCatalog $catalog = null,
    ) {}

    /**
     * @param list<string> $gauges
     *
     * @return Latest
     */
    public function latest(array $gauges): array
    {
        $latest = [];
        foreach ($gauges as $gauge) {
            $latest[$gauge] = $this->rows->latest($gauge);
        }

        return $latest;
    }

    /**
     * @param Latest $latest
     *
     * @return DateTimeImmutable|null the older one of the newest instants; null if a gauge has no value at all
     */
    public function asOf(array $latest): ?DateTimeImmutable
    {
        $asOf = null;
        foreach ($latest as $row) {
            if (null === $row) {
                return null;
            }
            if (null === $asOf || $row['at'] < $asOf) {
                $asOf = $row['at'];
            }
        }

        return $asOf;
    }

    /**
     * @param list<string> $gauges
     * @param Latest $latest
     *
     * @return list<array{key: string, name: string, river: string, source: string, flowM3s: ?float, asOf: ?string}>
     */
    public function describe(array $gauges, array $latest): array
    {
        $result = [];
        foreach ($gauges as $key) {
            $meta = null === $this->catalog ? $this->configMeta($key) : $this->catalog->gauge($key);
            if (null === $meta) {
                continue;
            }
            $row = $latest[$key] ?? null;
            $result[] = [
                'key' => $key,
                'name' => $meta['name'],
                'river' => $meta['river'],
                'source' => $meta['source'],
                'flowM3s' => $row['flowM3s'] ?? null,
                'asOf' => null === $row ? null : $this->time->format($row['at']),
            ];
        }

        return $result;
    }

    public function maxAgeMinutes(string $gauge): int
    {
        return null === $this->catalog ? $this->config->maxAgeMinutes : $this->catalog->maxAgeMinutes($gauge);
    }

    /**
     * @return array{key: string, name: string, river: string, designFlowM3s: ?float, source: string, resolution: string}|null
     */
    private function configMeta(string $key): ?array
    {
        $meta = $this->config->gaugeMeta($key);

        return (
            null === $meta
                ? null
                : [
                    'key' => $key,
                    ...$meta,
                    'source' => 'hnd',
                    'resolution' => 'quarter-hour',
                ]
        );
    }
}
