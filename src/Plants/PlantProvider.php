<?php

declare(strict_types=1);

namespace App\Plants;

use App\Api\Aggregate;
use App\Api\Dto\PlantsDto;
use App\Api\PlaceFleet;
use App\Entity\HydroUnit;
use App\Entity\Place;
use App\Entity\PvUnit;
use App\Entity\StorageUnit;
use App\Enum\PvLocation;
use App\Enum\UnitStatus;
use App\Repository\HydroUnitRepository;
use App\Repository\PvUnitRepository;
use App\Repository\StorageUnitRepository;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Plants for the map as GeoJSON. PlantVisibility decides per unit; only the fields allowed for a point leave the
 * backend, everything else in operation only adds to the city-wide aggregate.
 *
 * @phpstan-type Plant array{
 *     id: string,
 *     kind: PlantKind,
 *     latitude: float,
 *     longitude: float,
 *     kw: float,
 *     kwh: ?float,
 *     commissioned: ?string,
 *     name: ?string,
 *     municipal: bool
 * }
 * @phpstan-type Aggregate array{pv: array{units: int, kw: float}, storage: array{units: int, kw: float, kwh: float}, hydro: array{units: int, kw: float}}
 */
final readonly class PlantProvider
{
    public function __construct(
        private PvUnitRepository $pvUnits,
        private StorageUnitRepository $storageUnits,
        private HydroUnitRepository $hydroUnits,
        private PlaceFleet $fleet,
        private PlantVisibility $visibility,
        #[Autowire('%app.plants.mastr_unit_url%')]
        private string $unitUrl,
    ) {}

    public function featureCollection(Place $place): PlantsDto
    {
        [$points, $aggregate] = $this->collect($place);

        return PlantsDto::fromArray([
            'type' => 'FeatureCollection',
            'center' => ['latitude' => $place->latitude, 'longitude' => $place->longitude],
            'features' => array_map(fn(array $plant): array => [
                'type' => 'Feature',
                'id' => $plant['id'],
                'geometry' => ['type' => 'Point', 'coordinates' => [$plant['longitude'], $plant['latitude']]],
                'properties' => [
                    'kind' => $plant['kind']->value,
                    'kw' => $plant['kw'],
                    'kwh' => $plant['kwh'],
                    'commissioned' => $plant['commissioned'],
                    'name' => $plant['name'],
                    'municipal' => $plant['municipal'],
                    'unitUrl' => str_replace('{number}', rawurlencode($plant['id']), $this->unitUrl),
                ],
            ], $points),
            'aggregate' => $aggregate,
        ]);
    }

    /**
     * Units shown as their own point, largest first (also for app:plants:list).
     *
     * @return list<Plant>
     */
    public function points(Place $place): array
    {
        return $this->collect($place)[0];
    }

    /**
     * @return array{list<Plant>, Aggregate}
     */
    private function collect(Place $place): array
    {
        $aggregate = $this->fleet->aggregate($place);
        if (null !== $aggregate) {
            return self::collectAggregate($aggregate);
        }
        $points = [];
        $totals = ['pv' => [0, 0.0, 0.0], 'storage' => [0, 0.0, 0.0], 'hydro' => [0, 0.0, 0.0]];
        foreach ($this->units($place) as [$unit, $kind, $kw, $kwh, $municipal]) {
            $decision = $this->decide($unit, $kind);
            if ($decision->point) {
                $name = $decision->showName ? $unit->operatorName : null;
                $points[] = $this->plant($unit, $kind, $kw, $kwh, $municipal, $name);
                continue;
            }
            if (!$decision->aggregated) {
                continue;
            }
            $group = match ($kind) {
                PlantKind::PvRoof, PlantKind::PvGround => 'pv',
                PlantKind::Storage => 'storage',
                PlantKind::Hydro => 'hydro',
            };
            $totals[$group] = [$totals[$group][0] + 1, $totals[$group][1] + $kw, $totals[$group][2] + ($kwh ?? 0.0)];
        }
        usort($points, static fn(array $a, array $b): int => [$b['kw'], $a['id']] <=> [$a['kw'], $b['id']]);

        return [
            $points,
            [
                'pv' => ['units' => $totals['pv'][0], 'kw' => round($totals['pv'][1], 1)],
                'storage' => [
                    'units' => $totals['storage'][0],
                    'kw' => round($totals['storage'][1], 1),
                    'kwh' => round($totals['storage'][2], 1),
                ],
                'hydro' => ['units' => $totals['hydro'][0], 'kw' => round($totals['hydro'][1], 1)],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{list<Plant>, Aggregate}
     */
    private static function collectAggregate(array $data): array
    {
        [$points, $pointKw, $pointCount, $pointKwh] = self::aggregatePoints($data['points'] ?? null);

        return [$points, self::remainingAggregate($data, $pointKw, $pointCount, $pointKwh)];
    }

    /**
     * @return array{list<Plant>, array{pv: float, storage: float, hydro: float}, array{pv: int, storage: int, hydro: int}, float}
     */
    private static function aggregatePoints(mixed $rawPoints): array
    {
        $points = [];
        $pointKw = ['pv' => 0.0, 'storage' => 0.0, 'hydro' => 0.0];
        $pointCount = ['pv' => 0, 'storage' => 0, 'hydro' => 0];
        $pointKwh = 0.0;
        foreach (Aggregate::list($rawPoints) as $raw) {
            $kind = PlantKind::tryFrom(Aggregate::text($raw, 'kind') ?? '');
            if (null === $kind) {
                continue;
            }
            $kw = Aggregate::float($raw, 'kw');
            $kwhRaw = $raw['kwh'] ?? null;
            $kwh = is_numeric($kwhRaw) ? (float) $kwhRaw : null;
            $points[] = [
                'id' => Aggregate::text($raw, 'id') ?? '',
                'kind' => $kind,
                'latitude' => Aggregate::float($raw, 'latitude'),
                'longitude' => Aggregate::float($raw, 'longitude'),
                'kw' => $kw,
                'kwh' => $kwh,
                'commissioned' => Aggregate::text($raw, 'commissioned'),
                'name' => Aggregate::text($raw, 'name'),
                'municipal' => true === ($raw['municipal'] ?? null),
            ];
            $group = match ($kind) {
                PlantKind::PvRoof, PlantKind::PvGround => 'pv',
                PlantKind::Storage => 'storage',
                PlantKind::Hydro => 'hydro',
            };
            $pointKw[$group] += $kw;
            ++$pointCount[$group];
            if (null !== $kwh) {
                $pointKwh += $kwh;
            }
        }

        return [$points, $pointKw, $pointCount, $pointKwh];
    }

    /**
     * @param array<string, mixed> $data
     * @param array{pv: float, storage: float, hydro: float} $pointKw
     * @param array{pv: int, storage: int, hydro: int} $pointCount
     *
     * @return Aggregate
     */
    private static function remainingAggregate(array $data, array $pointKw, array $pointCount, float $pointKwh): array
    {
        $pv = Aggregate::section(Aggregate::section($data, 'pv'), 'operating');
        $storage = Aggregate::section(Aggregate::section($data, 'storage'), 'operating');
        $hydro = Aggregate::section(Aggregate::section($data, 'hydro'), 'operating');

        return [
            'pv' => [
                'units' => max(0, Aggregate::int($pv, 'units') - $pointCount['pv']),
                'kw' => round(max(0.0, Aggregate::float($pv, 'kwp') - $pointKw['pv']), 1),
            ],
            'storage' => [
                'units' => max(0, Aggregate::int($storage, 'units') - $pointCount['storage']),
                'kw' => round(max(0.0, Aggregate::float($storage, 'kw') - $pointKw['storage']), 1),
                'kwh' => round(max(0.0, Aggregate::float($storage, 'kwh') - $pointKwh), 1),
            ],
            'hydro' => [
                'units' => max(0, Aggregate::int($hydro, 'units') - $pointCount['hydro']),
                'kw' => round(max(0.0, Aggregate::float($hydro, 'kw') - $pointKw['hydro']), 1),
            ],
        ];
    }

    /**
     * @return list<array{PvUnit|StorageUnit|HydroUnit, PlantKind, float, ?float, bool}>
     */
    private function units(Place $place): array
    {
        return [
            ...array_map(static fn(PvUnit $unit): array => [
                $unit,
                PvLocation::Ground === $unit->location ? PlantKind::PvGround : PlantKind::PvRoof,
                $unit->grossKwp,
                null,
                $unit->municipal,
            ], $this->pvUnits->findAllForPlace($place)),
            ...array_map(static fn(StorageUnit $unit): array => [
                $unit,
                PlantKind::Storage,
                $unit->powerKw,
                $unit->usableKwh,
                false,
            ], $this->storageUnits->findAllForPlace($place)),
            ...array_map(static fn(HydroUnit $unit): array => [
                $unit,
                PlantKind::Hydro,
                $unit->grossKw,
                null,
                false,
            ], $this->hydroUnits->findAllForPlace($place)),
        ];
    }

    /**
     * @return Plant
     */
    private function plant(
        PvUnit|StorageUnit|HydroUnit $unit,
        PlantKind $kind,
        float $kw,
        ?float $kwh,
        bool $municipal,
        ?string $name,
    ): array {
        return [
            'id' => $unit->mastrNumber,
            'kind' => $kind,
            'latitude' => round($unit->latitude ?? 0.0, 5),
            'longitude' => round($unit->longitude ?? 0.0, 5),
            'kw' => round($kw, 1),
            'kwh' => null === $kwh ? null : round($kwh, 1),
            'commissioned' => self::month($unit->commissionedAt),
            'name' => $name,
            'municipal' => $municipal,
        ];
    }

    private function decide(PvUnit|StorageUnit|HydroUnit $unit, PlantKind $kind): PlantDecision
    {
        return $this->visibility->decide(
            $kind,
            $unit->operatorOrganisation,
            UnitStatus::Operating === $unit->status,
            $unit->latitude,
            $unit->longitude,
            $unit->operatorName,
        );
    }

    private static function month(?DateTimeImmutable $date): ?string
    {
        return $date?->format('Y-m');
    }
}
