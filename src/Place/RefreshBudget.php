<?php

declare(strict_types=1);

namespace App\Place;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hourly budget for the refreshes visitors trigger (Open-Meteo forecast and weather, KBA lookups). Anyone can open
 * postal code after postal code, and every request leaves from the one shared IP of the hosting. A fixed window in
 * the cache; parallel requests may overshoot it by a few, which is fine for a coarse limit.
 */
final readonly class RefreshBudget
{
    private const string KEY = 'singoldstrom.place.refresh_budget';
    private const int WINDOW_SECONDS = 3600;

    public function __construct(
        #[Autowire(service: 'cache.place_budget')]
        private CacheItemPoolInterface $cache,
        private ClockInterface $clock,
        #[Autowire('%app.place.refresh_budget_per_hour%')]
        private int $perHour,
    ) {}

    public function hasRemaining(): bool
    {
        return $this->window()[1] < $this->perHour;
    }

    /**
     * Takes one refresh from the budget of the current hour.
     *
     * @return bool false when the budget is used up
     */
    public function take(): bool
    {
        [$windowStart, $count] = $this->window();
        if ($count >= $this->perHour) {
            return false;
        }
        $item = $this->cache->getItem(self::KEY);
        $item->set(['windowStart' => $windowStart, 'count' => $count + 1]);
        $item->expiresAfter(self::WINDOW_SECONDS);
        $this->cache->save($item);

        return true;
    }

    /**
     * @return array{0: int, 1: int} start of the current window and refreshes taken in it
     */
    private function window(): array
    {
        $now = $this->clock->now()->getTimestamp();
        $value = $this->cache->getItem(self::KEY)->get();
        if (
            !is_array($value)
            || !is_int($value['windowStart'] ?? null)
            || !is_int($value['count'] ?? null)
            || ($now - $value['windowStart']) >= self::WINDOW_SECONDS
        ) {
            return [$now, 0];
        }

        return [$value['windowStart'], $value['count']];
    }
}
