<?php

declare(strict_types=1);

namespace App\Consumption;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Caches the lazily fetched UBA KomET rows in the local JSON cache and can force a refresh for the warmup cron.
 */
final readonly class KometDataset
{
    public function __construct(
        private KometClient $client,
        private ConsumptionCacheLoader $cache,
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
        $cached = $this->cache->remember(
            'komet',
            $this->maxAgeDays,
            fn(): array => ['rows' => $this->client->fetch()],
            'KomET',
        );

        return is_array($cached['rows'] ?? null) ? $cached['rows'] : null;
    }

    public function refresh(): bool
    {
        return $this->cache->refresh('komet', fn(): array => ['rows' => $this->client->fetch()], 'KomET');
    }
}
