<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Sums the PV figures of region aggregates and combines the balcony, orientation and point accumulators.
 */
final class RegionPvAggregator
{
    private readonly RegionPairMap $operatingByYear;
    private readonly RegionBuildoutMap $buildout;
    private readonly RegionPairMap $usage;
    private readonly RegionPairMap $location;
    private readonly RegionBalconyAggregator $balcony;
    private readonly RegionBucketAggregator $buckets;
    private readonly RegionPointAggregator $points;
    private float $kwp = 0.0;
    private int $units = 0;
    private float $fallbackKwp = 0.0;

    public function __construct(bool $withPoints)
    {
        $this->operatingByYear = new RegionPairMap();
        $this->buildout = new RegionBuildoutMap();
        $this->usage = new RegionPairMap();
        $this->location = new RegionPairMap();
        $this->balcony = new RegionBalconyAggregator();
        $this->buckets = new RegionBucketAggregator();
        $this->points = new RegionPointAggregator();
        $this->withPoints = $withPoints;
    }

    private readonly bool $withPoints;

    /**
     * @param array<array-key, mixed> $data
     */
    public function add(array $data): void
    {
        $pv = Aggregate::section($data, 'pv');
        $operating = Aggregate::section($pv, 'operating');
        $this->kwp += Aggregate::float($operating, 'kwp');
        $this->units += Aggregate::int($operating, 'units');
        $this->fallbackKwp += Aggregate::float($operating, 'fallbackKwp');
        $this->operatingByYear->add(Aggregate::section($pv, 'operatingByYear'), 'kwp');
        $this->buildout->add(Aggregate::section($pv, 'buildout'), 'Kwp');
        $this->usage->add(Aggregate::section($pv, 'usage'), 'kwp');
        $this->location->add(Aggregate::section($pv, 'location'), 'kwp');
        $this->balcony->add(Aggregate::section($pv, 'balcony'));
        $this->buckets->add(Aggregate::list($pv['buckets'] ?? null));
        if ($this->withPoints) {
            $this->points->add(Aggregate::list($data['points'] ?? null));
        }
    }

    /**
     * @return array{pv: array<string, mixed>, points: list<array<array-key, mixed>>}
     */
    public function result(int $maxPoints): array
    {
        return [
            'pv' => [
                'operating' => [
                    'kwp' => round($this->kwp, 1),
                    'units' => $this->units,
                    'fallbackKwp' => round($this->fallbackKwp, 1),
                ],
                'operatingByYear' => $this->operatingByYear->result('kwp'),
                'buildout' => $this->buildout->result('Kwp'),
                'usage' => $this->usage->result('kwp'),
                'location' => $this->location->result('kwp'),
                'balcony' => $this->balcony->result(),
                'buckets' => $this->buckets->result(),
            ],
            'points' => $this->points->result($maxPoints),
        ];
    }
}
