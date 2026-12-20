<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Row-oriented adapter on top of ConsumptionCache: stores one normalized row per source/cache key and falls back to
 * a stale row when the upstream request fails.
 */
final readonly class ConsumptionRowCache
{
    public function __construct(
        private ConsumptionCacheLoader $cache,
    ) {}

    /**
     * @param callable(): (array<string, mixed>|null) $fetch
     *
     * @return array<string, mixed>|null
     */
    public function load(string $key, int $maxAgeDays, callable $fetch, string $label): ?array
    {
        $cached = $this->cache->remember(
            $key,
            $maxAgeDays,
            static function () use ($fetch): ?array {
                $row = $fetch();

                return is_array($row) ? ['row' => $row] : null;
            },
            $label,
        );

        return is_array($cached) ? self::validRow($cached['row'] ?? null) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function validRow(mixed $row): ?array
    {
        if (!is_array($row)) {
            return null;
        }
        /** @var array<string, mixed> $row */
        return $row;
    }
}
