<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Sums storage and hydropower figures of region aggregates.
 */
final class RegionStorageAggregator
{
    private readonly RegionPairMap $operatingByYear;
    private readonly RegionBuildoutMap $buildout;
    private float $kwh = 0.0;
    private float $kw = 0.0;
    private int $units = 0;
    private float $hydroKw = 0.0;
    private int $hydroUnits = 0;

    public function __construct()
    {
        $this->operatingByYear = new RegionPairMap();
        $this->buildout = new RegionBuildoutMap();
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public function add(array $data): void
    {
        $storage = Aggregate::section($data, 'storage');
        $operating = Aggregate::section($storage, 'operating');
        $this->kwh += Aggregate::float($operating, 'kwh');
        $this->kw += Aggregate::float($operating, 'kw');
        $this->units += Aggregate::int($operating, 'units');
        $this->operatingByYear->add(Aggregate::section($storage, 'operatingByYear'), 'kwh');
        $this->buildout->add(Aggregate::section($storage, 'buildout'), 'Kwh');
        $hydro = Aggregate::section(Aggregate::section($data, 'hydro'), 'operating');
        $this->hydroKw += Aggregate::float($hydro, 'kw');
        $this->hydroUnits += Aggregate::int($hydro, 'units');
    }

    /**
     * @return array{storage: array<string, mixed>, hydro: array<string, mixed>}
     */
    public function result(): array
    {
        return [
            'storage' => [
                'operating' => ['kwh' => round($this->kwh, 1), 'kw' => round($this->kw, 1), 'units' => $this->units],
                'operatingByYear' => $this->operatingByYear->result('kwh'),
                'buildout' => $this->buildout->result('Kwh'),
            ],
            'hydro' => ['operating' => ['kw' => round($this->hydroKw, 1), 'units' => $this->hydroUnits]],
        ];
    }
}
