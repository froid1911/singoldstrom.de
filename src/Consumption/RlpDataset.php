<?php

declare(strict_types=1);

namespace App\Consumption;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Caches RLP Energieatlas rows per region code in the local JSON cache.
 */
final readonly class RlpDataset
{
    public function __construct(
        private RlpConsumptionClient $client,
        private ConsumptionRowCache $cache,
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
        return $this->cache->load(
            'rlp-' . $code,
            $this->maxAgeDays,
            fn(): ?array => $this->client->fetch($code),
            'RLP ' . $code,
        );
    }
}
