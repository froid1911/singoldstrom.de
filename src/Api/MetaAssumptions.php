<?php

declare(strict_types=1);

namespace App\Api;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Configurable estimation and market assumptions exposed by /api/meta. Grouping keeps the MetaProvider constructor
 * focused on collaborators instead of a long list of scalar parameters.
 */
final readonly class MetaAssumptions
{
    public function __construct(
        #[Autowire('%app.estimation.performance_ratio%')]
        public float $performanceRatio,
        #[Autowire('%app.estimation.fallback_azimuth%')]
        public int $fallbackAzimuth,
        #[Autowire('%app.estimation.fallback_tilt%')]
        public int $fallbackTilt,
        #[Autowire('%app.estimation.tracked_tilt%')]
        public int $trackedTilt,
        #[Autowire('%app.estimation.tracked_factor%')]
        public float $trackedFactor,
        #[Autowire('%app.estimation.green_threshold%')]
        public float $greenThreshold,
        #[Autowire('%app.best_times.weight_renewable%')]
        public float $bestTimesWeightRenewable,
        #[Autowire('%app.best_times.weight_price%')]
        public float $bestTimesWeightPrice,
        #[Autowire('%app.best_times.weight_pv%')]
        public float $bestTimesWeightPv,
        #[Autowire('%app.best_times.window_hours%')]
        public int $bestTimesWindowHours,
        #[Autowire('%app.market.min_priced_share%')]
        public float $marketMinPricedShare,
    ) {}

    /**
     * @return array{weightRenewable: float, weightPrice: float, weightPv: float, windowHours: int}
     */
    public function bestTimes(): array
    {
        return [
            'weightRenewable' => $this->bestTimesWeightRenewable,
            'weightPrice' => $this->bestTimesWeightPrice,
            'weightPv' => $this->bestTimesWeightPv,
            'windowHours' => $this->bestTimesWindowHours,
        ];
    }

    /**
     * @return array{minPricedShare: float}
     */
    public function market(): array
    {
        return ['minPricedShare' => $this->marketMinPricedShare];
    }
}
