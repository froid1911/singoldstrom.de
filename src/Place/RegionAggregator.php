<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Sums the per-postal-code MaStR aggregates of a region into the place_aggregate structure.
 */
final class RegionAggregator
{
    private readonly RegionPvAggregator $pv;
    private readonly RegionStorageAggregator $storage;

    public function __construct(bool $withPoints = false)
    {
        $this->pv = new RegionPvAggregator($withPoints);
        $this->storage = new RegionStorageAggregator();
    }

    /**
     * @param array<array-key, mixed> $data per-postal-code aggregate (place_aggregate format)
     */
    public function add(array $data): void
    {
        $this->pv->add($data);
        $this->storage->add($data);
    }

    /**
     * @return array<string, mixed> combined aggregate in place_aggregate format
     */
    public function result(int $maxPoints = 250): array
    {
        return [
            ...$this->pv->result($maxPoints),
            ...$this->storage->result(),
        ];
    }
}
