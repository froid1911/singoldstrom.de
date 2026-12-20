<?php

declare(strict_types=1);

namespace App\Consumption;

use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Lazy file-cache helper for place-scoped consumption sources. Stores one normalized row per source/cache key and
 * falls back to a stale row when the upstream request fails.
 */
final readonly class ConsumptionRowCache
{
    public function __construct(
        private ConsumptionCache $cache,
        private LoggerInterface $logger,
    ) {}

    /**
     * @param callable(): (array<string, mixed>|null) $fetch
     *
     * @return array<string, mixed>|null
     */
    public function load(string $key, int $maxAgeDays, callable $fetch, string $label): ?array
    {
        $ttl = $maxAgeDays * 86_400;
        $cached = $this->cache->readFresh($key, $ttl);
        $row = self::rowFromCache($cached);
        if (null !== $row) {
            return $row;
        }
        $handle = $this->cache->lock($key);
        if (null === $handle) {
            return $this->stale($key);
        }
        try {
            $cached = $this->cache->readFresh($key, $ttl);
            $row = self::rowFromCache($cached);
            if (null !== $row) {
                return $row;
            }
            try {
                $fresh = $fetch();
                $row = self::validRow($fresh);
                if (null !== $row) {
                    $this->cache->write($key, ['row' => $row]);

                    return $row;
                }

                return null;
            } catch (Throwable $exception) {
                $this->logger->warning($label . ' consumption refresh failed: {message}', [
                    'message' => $exception->getMessage(),
                ]);

                return $this->stale($key);
            }
        } finally {
            $this->cache->release($handle);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function stale(string $key): ?array
    {
        $stale = $this->cache->readStale($key);

        return is_array($stale) ? self::validRow($stale['row'] ?? null) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function rowFromCache(mixed $cached): ?array
    {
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
