<?php

declare(strict_types=1);

namespace App\Consumption;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Caches RLP Energieatlas rows per region code in the local JSON cache.
 */
final readonly class RlpDataset
{
    public function __construct(
        private RlpConsumptionClient $client,
        private ConsumptionCache $cache,
        private LoggerInterface $logger,
        #[Autowire('%app.consumption.rlp.max_age_days%')]
        private int $maxAgeDays,
    ) {}

    public function maxAgeDays(): int
    {
        return $this->maxAgeDays;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function row(string $code): ?array
    {
        $key = 'rlp-' . $code;
        $ttl = $this->maxAgeDays * 86_400;
        $cached = $this->cache->readFresh($key, $ttl);
        $row = is_array($cached) ? self::validRow($cached['row'] ?? null) : null;
        if (null !== $row) {
            return $row;
        }
        $handle = $this->cache->lock($key);
        if (null === $handle) {
            return $this->stale($key);
        }
        try {
            $cached = $this->cache->readFresh($key, $ttl);
            $row = is_array($cached) ? self::validRow($cached['row'] ?? null) : null;
            if (null !== $row) {
                return $row;
            }

            return $this->fetchAndWrite($code, $key);
        } finally {
            $this->cache->release($handle);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchAndWrite(string $code, string $key): ?array
    {
        try {
            $row = $this->client->fetch($code);
            if (null !== $row) {
                $this->cache->write($key, ['row' => $row]);

                return $row;
            }

            return null;
        } catch (Throwable $exception) {
            $this->logger->warning('RLP consumption refresh for {code} failed: {message}', [
                'code' => $code,
                'message' => $exception->getMessage(),
            ]);

            return $this->stale($key);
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
    private static function validRow(mixed $row): ?array
    {
        if (!is_array($row)) {
            return null;
        }
        /** @var array<string, mixed> $row */
        return $row;
    }
}
