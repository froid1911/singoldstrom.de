<?php

declare(strict_types=1);

namespace App\Consumption;

use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Fetch-through and refresh policy on top of the raw JSON cache. Providers delegate TTL, locking and stale fallback
 * here instead of repeating the same flow.
 */
final readonly class ConsumptionCacheLoader
{
    public function __construct(
        private ConsumptionCache $cache,
        private LoggerInterface $logger,
    ) {}

    /**
     * Reads a fresh entry or fetches and caches it; on a fetch failure the stale entry is reused.
     *
     * @param callable(): (array<string, mixed>|null) $fetch
     *
     * @return array<string, mixed>|null
     */
    public function remember(string $key, int $maxAgeDays, callable $fetch, string $label): ?array
    {
        $ttl = $maxAgeDays * 86_400;
        $cached = $this->cache->readFresh($key, $ttl);
        if (null !== $cached) {
            return $cached;
        }
        $handle = $this->cache->lock($key);
        if (null === $handle) {
            return $this->cache->readStale($key);
        }
        try {
            $cached = $this->cache->readFresh($key, $ttl);
            if (null !== $cached) {
                return $cached;
            }
            try {
                $fresh = $fetch();
                if (null === $fresh) {
                    return null;
                }
                $this->cache->write($key, $fresh);

                return $fresh;
            } catch (Throwable $exception) {
                $this->logger->warning($label . ' consumption refresh failed: {message}', [
                    'message' => $exception->getMessage(),
                ]);

                return $this->cache->readStale($key);
            }
        } finally {
            $this->cache->release($handle);
        }
    }

    /**
     * Fetches and writes a cache entry regardless of TTL, used by warmup commands and cron.
     *
     * @param callable(): (array<string, mixed>|null) $fetch
     */
    public function refresh(string $key, callable $fetch, string $label): bool
    {
        $handle = $this->cache->lock($key);
        if (null === $handle) {
            return false;
        }
        try {
            $fresh = $fetch();
            if (null === $fresh) {
                return false;
            }
            $this->cache->write($key, $fresh);

            return true;
        } catch (Throwable $exception) {
            $this->logger->warning($label . ' consumption refresh failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        } finally {
            $this->cache->release($handle);
        }
    }
}
