<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Dto\ChargingStationsDto;
use App\Charging\NationalChargingAreaStats;
use App\Entity\ChargingStation;
use App\Entity\NationalChargingStation;
use App\Entity\Place;
use App\Enum\ChargingType;
use App\Enum\PlaceKind;
use App\Repository\ChargingStationRepository;
use App\Repository\NationalChargingStationRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Charging stations as GeoJSON and key figures for the summary. Places without their own imported stations (everything
 * except the default place) use the nationwide register rows within the radius around the place centre; regions use
 * all stations whose postal code belongs to the region (lists/maps only up to MAX_FEATURES stations).
 */
final readonly class ChargingProvider
{
    private const int MAX_FEATURES = 8000;

    public function __construct(
        private ChargingStationRepository $stations,
        private NationalChargingStationRepository $national,
        private NationalChargingAreaStats $areaStats,
        #[Autowire('%app.charging.radius_km%')]
        private float $radiusKm,
    ) {}

    public function featureCollection(Place $place, ?string $bbox = null, ?int $zoom = null): ChargingStationsDto
    {
        if ($place->isArea()) {
            $postalCodes = self::areaPostalCodes($place);
            $counts = $this->areaStats->counts($postalCodes);
            $truncated = $counts['stationCount'] > self::MAX_FEATURES;
            if (!$truncated) {
                $stations = $this->national->findByPostalCodes($postalCodes);

                return ChargingStationsDto::fromArray([
                    'type' => 'FeatureCollection',
                    'center' => ['latitude' => $place->latitude, 'longitude' => $place->longitude],
                    'radiusKm' => $this->radiusKm,
                    'scope' => 'area',
                    'summary' => $counts,
                    'totalStations' => $counts['stationCount'],
                    'truncated' => false,
                    'features' => array_map(self::feature(...), $stations),
                ]);
            }
            $map = $this->largeAreaFeatures($postalCodes, BoundingBox::parse($bbox), $zoom ?? 8);

            return ChargingStationsDto::fromArray([
                'type' => 'FeatureCollection',
                'center' => ['latitude' => $place->latitude, 'longitude' => $place->longitude],
                'radiusKm' => $this->radiusKm,
                'scope' => 'area',
                'summary' => $counts,
                'totalStations' => $counts['stationCount'],
                'truncated' => true,
                'clustered' => $map['clustered'],
                'features' => $map['features'],
            ]);
        }

        return ChargingStationsDto::fromArray([
            'type' => 'FeatureCollection',
            'center' => ['latitude' => $place->latitude, 'longitude' => $place->longitude],
            'radiusKm' => $this->radiusKm,
            'features' => array_map(self::feature(...), $this->stations($place)),
        ]);
    }

    /**
     * @param list<string>|null $postalCodes
     * @param array{minLat: float, maxLat: float, minLon: float, maxLon: float}|null $bounds
     *
     * @return array{clustered: bool, features: list<array<string, mixed>>}
     */
    private function largeAreaFeatures(?array $postalCodes, ?array $bounds, int $zoom): array
    {
        if (null !== $bounds && $this->national->countInBounds($postalCodes, $bounds) <= self::MAX_FEATURES) {
            $stations = $this->national->findInBounds($postalCodes, $bounds, self::MAX_FEATURES);

            return ['clustered' => false, 'features' => array_map(self::feature(...), $stations)];
        }
        $cell = (360.0 / (2 ** max(1, min(18, $zoom)))) * (60.0 / 256.0);
        $rows = $this->national->clusterInBounds($postalCodes, $bounds, $cell);

        return ['clustered' => true, 'features' => array_map(self::clusterFeature(...), $rows)];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function clusterFeature(array $row): array
    {
        $count = max(1, (int) ($row['station_count'] ?? 0));
        $chargePoints = max(0, (int) ($row['charge_points'] ?? 0));
        $fastPoints = max(0, (int) ($row['fast_points'] ?? 0));
        $latitude = (float) ($row['latitude'] ?? 0.0);
        $longitude = (float) ($row['longitude'] ?? 0.0);

        return [
            'type' => 'Feature',
            'id' => sprintf('cluster:%.5F:%.5F', $latitude, $longitude),
            'geometry' => ['type' => 'Point', 'coordinates' => [$longitude, $latitude]],
            'properties' => [
                'operator' => sprintf('%d Standorte', $count),
                'street' => '',
                'postalCode' => '',
                'city' => '',
                'powerKw' => round((float) ($row['power_kw'] ?? 0.0), 1),
                'chargePoints' => $chargePoints,
                'connectors' => [],
                'type' => $fastPoints > 0 && $fastPoints === $chargePoints ? 'fast' : 'normal',
                'commissionedAt' => null,
                'clusterCount' => $count,
            ],
        ];
    }

    /**
     * @return array{stationCount: int, chargePointCount: int, fastChargePointCount: int, totalPowerKw: float, addedChargePointsThisYear: int}
     */
    public function summary(Place $place, int $year): array
    {
        if ($place->isArea()) {
            return $this->areaStats->summary(self::areaPostalCodes($place), $year);
        }
        $stations = $this->stations($place);
        $points = static fn(array $list): int => array_sum(array_map(
            static fn(ChargingStation|NationalChargingStation $s): int => $s->chargePointCount,
            $list,
        ));

        return [
            'stationCount' => count($stations),
            'chargePointCount' => $points($stations),
            'fastChargePointCount' => $points(array_filter(
                $stations,
                static fn(ChargingStation|NationalChargingStation $s): bool => ChargingType::Fast === $s->type,
            )),
            'totalPowerKw' => round(
                array_sum(array_map(
                    static fn(ChargingStation|NationalChargingStation $s): float => $s->totalPowerKw,
                    $stations,
                )),
                1,
            ),
            'addedChargePointsThisYear' => $points(array_filter(
                $stations,
                static fn(ChargingStation|NationalChargingStation $s): bool => (
                    (int) $s->commissionedAt?->format('Y') === $year
                ),
            )),
        ];
    }

    /**
     * Charging power and charge points per commissioning year (stations without date are skipped).
     *
     * @return array<int, array{kw: float, points: int}>
     */
    public function byYear(Place $place): array
    {
        if ($place->isArea()) {
            return $this->areaStats->byYear(self::areaPostalCodes($place));
        }
        $years = [];
        foreach ($this->stations($place) as $station) {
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

    /**
     * @return list<ChargingStation|NationalChargingStation>
     */
    private function stations(Place $place): array
    {
        $national = $this->national->findWithin($place->latitude, $place->longitude, $this->radiusKm);
        if ([] !== $national) {
            return $national;
        }

        return $this->stations->findAllOrdered($place);
    }

    /**
     * @return list<string>|null null means all of Germany
     */
    private static function areaPostalCodes(Place $place): ?array
    {
        return PlaceKind::Country === $place->kind ? null : $place->postalCodes;
    }

    /**
     * @return array<string, mixed>
     */
    private static function feature(ChargingStation|NationalChargingStation $station): array
    {
        return [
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
        ];
    }
}
