<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Consumption\ConsumptionEstimator;
use App\Entity\Place;
use App\Place\PlaceResolver;
use App\Repository\HydroUnitRepository;

/**
 * Hydropower of the city as installed capacity and expected annual yield (capacity × full load hours). There is no
 * current output: discharge data may not be fetched automatically. Only the sum over all operating units is published.
 */
final readonly class HydroProvider
{
    public function __construct(
        private HydroUnitRepository $hydroUnits,
        private HydroConfig $config,
        private ConsumptionEstimator $consumption,
        private ?PlaceResolver $places = null,
    ) {}

    /**
     * @return array{units: int, capacityKw: float, annualMwh: float, consumptionShare: ?float, assumptions: array{fullLoadHours: int, source: string}}
     */
    public function hydro(?Place $place = null): array
    {
        $place ??= $this->places?->defaultPlace();
        $units = $this->hydroUnits->findOperating($place);
        $capacity = 0.0;
        foreach ($units as $unit) {
            $capacity += $unit->netKw;
        }
        $annualMwh = ($capacity * $this->config->fullLoadHours) / 1000;
        $consumption = $this->consumption->annualMwh();

        return [
            'units' => count($units),
            'capacityKw' => round($capacity, 1),
            'annualMwh' => round($annualMwh, 0),
            'consumptionShare' => $consumption <= 0.0 ? null : round($annualMwh / $consumption, 4),
            'assumptions' => $this->config->assumptions(),
        ];
    }
}
