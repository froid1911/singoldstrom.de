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
        $cached = $this->cached($key);

        return null !== $cached ? $cached : $this->lockAndBuild($key, $region);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function cached(string $key): ?array
    {
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }
        $cached = $this->store->find($key);
        if (null === $cached) {
            return null;
        }
        $this->cache[$key] = $cached;

        return $cached;
    }

    /**
     * @return array<string, mixed>
     */
    private function lockAndBuild(string $key, RegionEntry $region): array
    {
        $handle = $this->store->lock($key);
        try {
            $cached = $this->cached($key);
            if (null !== $cached) {
                return $cached;
            }
            $data = $this->build($region);
            $this->store->save($key, $data);
            $this->cache[$key] = $data;

            return $data;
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
