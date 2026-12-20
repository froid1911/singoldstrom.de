<?php

declare(strict_types=1);

namespace App\Place;

use App\Enum\PlaceKind;

/**
 * Lazily builds and caches the MaStR aggregate of a region from the nationwide per-postal-code rows. The cache table
 * is cleared whenever a new place_aggregate import replaces the postal code rows, so it never serves stale figures.
 */
final class RegionAggregateProvider
{
    private const int MAX_POINTS = 250;

    /** @var array<string, array<string, mixed>> */
    private array $cache = [];

    public function __construct(
        private readonly RegionDirectory $directory,
        private readonly RegionAggregateStore $store,
        private readonly RegionAggregateRows $rows,
    ) {}

    /**
     * @return array<string, mixed>|null null when the area key is unknown
     */
    public function data(string $key): ?array
    {
        $region = $this->directory->find($key);
        if (null === $region) {
            return null;
        }
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }
        $cached = $this->store->find($key);
        if (null !== $cached) {
            return $this->cache[$key] = $cached;
        }

        $handle = $this->store->lock($key);
        try {
            $cached = $this->store->find($key);
            if (null !== $cached) {
                return $this->cache[$key] = $cached;
            }
            $data = $this->build($region);
            $this->store->save($key, $data);

            return $this->cache[$key] = $data;
        } finally {
            $this->store->release($handle);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function build(RegionEntry $region): array
    {
        $aggregator = new RegionAggregator(in_array($region->kind, [PlaceKind::City, PlaceKind::District], true));
        foreach ($this->rows->forRegion($region) as $data) {
            $aggregator->add($data);
        }

        return $aggregator->result(self::MAX_POINTS);
    }
}
