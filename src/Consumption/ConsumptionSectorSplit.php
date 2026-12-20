<?php

declare(strict_types=1);

namespace App\Consumption;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Splits a published annual total into the three load-profile sectors when a source does not publish a sector split.
 * The split is transparently named in the source's method text.
 */
final readonly class ConsumptionSectorSplit
{
    public function __construct(
        #[Autowire('%app.consumption.estimate.household_share%')]
        private float $householdShare,
        #[Autowire('%app.consumption.estimate.commercial_share%')]
        private float $commercialShare,
        #[Autowire('%app.consumption.estimate.municipal_share%')]
        private float $municipalShare,
    ) {}

    /**
     * @return array{householdsMwh: float, commercialMwh: float, municipalMwh: float}
     */
    public function split(float $totalMwh): array
    {
        return [
            'householdsMwh' => $totalMwh * $this->householdShare,
            'commercialMwh' => $totalMwh * $this->commercialShare,
            'municipalMwh' => $totalMwh * $this->municipalShare,
        ];
    }

    public function label(): string
    {
        return sprintf(
            '%d/%d/%d %%',
            round($this->householdShare * 100),
            round($this->commercialShare * 100),
            round($this->municipalShare * 100),
        );
    }
}
