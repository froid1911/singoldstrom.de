<?php

declare(strict_types=1);

namespace App\Plants;

use App\Api\Aggregate;

/**
 * Builds map points and the remaining area aggregate from a stored place aggregate.
 *
 * @phpstan-type Point array{
 *     id: string,
 *     kind: PlantKind,
 *     latitude: float,
 *     longitude: float,
 *     kw: float,
 *     kwh: ?float,
 *     commissioned: ?string,
 *     name: ?string,
 *     municipal: bool,
 *     fuel: ?string,
 *     renewable: ?bool
 * }
 */
final class PlantAggregate
{
    /**
     * @param array<string, mixed> $data
     *
     * @return array{list<Point>, array{pv: array{units: int, kw: float}, storage: array{units: int, kw: float, kwh: float}, hydro: array{units: int, kw: float}, generation: array{units: int, kw: ?float}}}
     */
    public static function collect(array $data, int $minGroup): array
    {
        [$points, $pointKw, $pointCount, $pointKwh] = self::aggregatePoints($data['points'] ?? null);

        return [$points, self::remainingAggregate($data, $pointKw, $pointCount, $pointKwh, $minGroup)];
    }

    /**
     * @return list<Point>
     */
    private static function points(mixed $rawPoints): array
    {
        $points = [];
        foreach (Aggregate::list($rawPoints) as $raw) {
            $kind = PlantKind::tryFrom(Aggregate::text($raw, 'kind') ?? '');
            if (null === $kind) {
                continue;
            }
            $kwhRaw = $raw['kwh'] ?? null;
            $renewableRaw = $raw['renewable'] ?? null;
            $points[] = [
                'id' => Aggregate::text($raw, 'id') ?? '',
                'kind' => $kind,
                'latitude' => Aggregate::float($raw, 'latitude'),
                'longitude' => Aggregate::float($raw, 'longitude'),
                'kw' => Aggregate::float($raw, 'kw'),
                'kwh' => is_numeric($kwhRaw) ? (float) $kwhRaw : null,
                'commissioned' => Aggregate::text($raw, 'commissioned'),
                'name' => Aggregate::text($raw, 'name'),
                'municipal' => true === ($raw['municipal'] ?? null),
                'fuel' => Aggregate::text($raw, 'fuel'),
                'renewable' => is_bool($renewableRaw) ? $renewableRaw : null,
            ];
        }

        return $points;
    }

    /**
     * @return array{list<Point>, array{pv: float, storage: float, hydro: float, generation: float}, array{pv: int, storage: int, hydro: int, generation: int}, float}
     */
    private static function aggregatePoints(mixed $rawPoints): array
    {
        $points = self::points($rawPoints);
        $pointKw = ['pv' => 0.0, 'storage' => 0.0, 'hydro' => 0.0, 'generation' => 0.0];
        $pointCount = ['pv' => 0, 'storage' => 0, 'hydro' => 0, 'generation' => 0];
        $pointKwh = 0.0;
        foreach ($points as $point) {
            $group = self::group($point['kind']);
            $pointKw[$group] += $point['kw'];
            ++$pointCount[$group];
            if (null !== $point['kwh']) {
                $pointKwh += $point['kwh'];
            }
        }

        return [0 => $points, 1 => $pointKw, 2 => $pointCount, 3 => $pointKwh];
    }

    /**
     * @param array<string, mixed> $data
     * @param array{pv: float, storage: float, hydro: float, generation: float} $pointKw
     * @param array{pv: int, storage: int, hydro: int, generation: int} $pointCount
     *
     * @return array{pv: array{units: int, kw: float}, storage: array{units: int, kw: float, kwh: float}, hydro: array{units: int, kw: float}, generation: array{units: int, kw: ?float}}
     */
    private static function remainingAggregate(
        array $data,
        array $pointKw,
        array $pointCount,
        float $pointKwh,
        int $minGroup,
    ): array {
        $pv = Aggregate::section(Aggregate::section($data, 'pv'), 'operating');
        $storage = Aggregate::section(Aggregate::section($data, 'storage'), 'operating');
        $hydro = Aggregate::section(Aggregate::section($data, 'hydro'), 'operating');
        $generation = Aggregate::section(Aggregate::section($data, 'generation'), 'operating');
        $generationUnits = max(0, Aggregate::int($generation, 'units') - $pointCount['generation']);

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
            'generation' => [
                'units' => $generationUnits,
                'kw' => $generationUnits < $minGroup
                    ? null
                    : round(max(0.0, Aggregate::float($generation, 'kw') - $pointKw['generation']), 1),
            ],
        ];
    }

    /**
     * @return 'pv'|'storage'|'hydro'|'generation'
     */
    private static function group(PlantKind $kind): string
    {
        return match ($kind) {
            PlantKind::PvRoof, PlantKind::PvGround => 'pv',
            PlantKind::Storage => 'storage',
            PlantKind::Hydro => 'hydro',
            PlantKind::Biomass, PlantKind::Thermal, PlantKind::Wind => 'generation',
        };
    }
}
