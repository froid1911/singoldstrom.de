<?php

declare(strict_types=1);

namespace App\Consumption;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Caches the lazily fetched UBA KomET rows in the local JSON cache and can force a refresh for the warmup cron.
 */
final readonly class KometDataset
{
    public function __construct(
        private KometClient $client,
        private ConsumptionCache $cache,
        private LoggerInterface $logger,
        #[Autowire('%app.consumption.komet.max_age_days%')]
        private int $maxAgeDays,
    ) {}

    public function maxAgeDays(): int
    {
        return $this->maxAgeDays;
    }

    /**
     * @return array<array-key, mixed>|null
     */
    public function rows(): ?array
    {
        $ttl = $this->maxAgeDays * 86_400;
        $cached = $this->cache->readFresh('komet', $ttl);
        if (null !== $cached) {
            return is_array($cached['rows'] ?? null) ? $cached['rows'] : null;
        }
        $handle = $this->cache->lock('komet');
        if (null === $handle) {
            return $this->staleRows();
        }
        try {
            $cached = $this->cache->readFresh('komet', $ttl);
            if (null !== $cached) {
                return is_array($cached['rows'] ?? null) ? $cached['rows'] : null;
            }
            if ($this->fetchAndWrite()) {
                $cached = $this->cache->readFresh('komet', $ttl);

                return is_array($cached['rows'] ?? null) ? $cached['rows'] : null;
            }

            return $this->staleRows();
        } finally {
            $this->cache->release($handle);
        }
    }

    public function refresh(): bool
    {
        $handle = $this->cache->lock('komet');
        if (null === $handle) {
            return false;
        }
        try {
            return $this->fetchAndWrite();
        } finally {
            $this->cache->release($handle);
        }
    }

    private function fetchAndWrite(): bool
    {
        try {
            $rows = $this->client->fetch();
            $this->cache->write('komet', ['rows' => $rows]);

            return true;
        } catch (Throwable $exception) {
            $this->logger->warning('KomET consumption refresh failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function staleRows(): ?array
    {
        $stale = $this->cache->readStale('komet');

        return is_array($stale['rows'] ?? null) ? $stale['rows'] : null;
    }
}
