<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\ChargingStation;
use App\Enum\ChargingType;
use App\Repository\ChargingStationRepository;

/**
 * Charging stations as GeoJSON and key figures for the summary.
 */
final readonly class ChargingProvider
{
    public function __construct(
        private ChargingStationRepository $stations,
    ) {}

    /**
     * @return array{type: 'FeatureCollection', features: list<array<string, mixed>>}
     */
    public function featureCollection(): array
    {
        return [
            'type' => 'FeatureCollection',
            'features' => array_map(static fn(ChargingStation $station): array => [
                'type' => 'Feature',
                'id' => $station->externalId,
                'geometry' => ['type' => 'Point', 'coordinates' => [$station->longitude, $station->latitude]],
                'properties' => [
                    'operator' => $station->operator,
                    'street' => $station->street,
                    'postalCode' => $station->postalCode,
                    'city' => $station->city,
                    'powerKw' => $station->totalPowerKw,
                    'chargePoints' => $station->chargePointCount,
                    'connectors' => $station->connectorTypes,
                    'type' => $station->type->value,
                    'commissionedAt' => $station->commissionedAt?->format('Y-m-d'),
                ],
            ], $this->stations->findAllOrdered()),
        ];
    }

    /**
     * @return array{stationCount: int, chargePointCount: int, fastChargePointCount: int, totalPowerKw: float, addedChargePointsThisYear: int}
     */
    public function summary(int $year): array
    {
        $stations = $this->stations->findAll();
        $points = static fn(array $list): int => array_sum(array_map(
            static fn(ChargingStation $s): int => $s->chargePointCount,
            $list,
        ));

        return [
            'stationCount' => count($stations),
            'chargePointCount' => $points($stations),
            'fastChargePointCount' => $points(array_filter(
                $stations,
                static fn(ChargingStation $s): bool => ChargingType::Fast === $s->type,
            )),
            'totalPowerKw' => round(
                array_sum(array_map(static fn(ChargingStation $s): float => $s->totalPowerKw, $stations)),
                1,
            ),
            'addedChargePointsThisYear' => $points(array_filter(
                $stations,
                static fn(ChargingStation $s): bool => (int) $s->commissionedAt?->format('Y') === $year,
            )),
        ];
    }

    /**
     * Charging power and charge points per commissioning year (stations without date are skipped).
     *
     * @return array<int, array{kw: float, points: int}>
     */
    public function byYear(): array
    {
        $years = [];
        foreach ($this->stations->findAll() as $station) {
            if (null === $station->commissionedAt) {
                continue;
            }
            $year = (int) $station->commissionedAt->format('Y');
            $years[$year] ??= ['kw' => 0.0, 'points' => 0];
            $years[$year]['kw'] += $station->totalPowerKw;
            $years[$year]['points'] += $station->chargePointCount;
        }

        return $years;
    }
}
