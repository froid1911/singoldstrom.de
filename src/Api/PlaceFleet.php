<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Place;
use App\Place\RegionAggregateProvider;
use App\Repository\PlaceAggregateRepository;
use App\Repository\PvUnitRepository;

/**
 * Bridge to the nationwide per-postal-code aggregates for places that have no own imported units. Places with unit
 * rows (the default place and explicitly extracted places) keep using the unit tables.
 */
final readonly class PlaceFleet
{
    public function __construct(
        private PvUnitRepository $pvUnits,
        private PlaceAggregateRepository $aggregates,
        private RegionAggregateProvider $regions,
    ) {}

    /**
     * @return array<string, mixed>|null null when the place uses the unit tables or has no nationwide data
     */
    public function aggregate(Place $place): ?array
    {
        if (null !== $this->pvUnits->findOneBy(['place' => $place])) {
            return null;
        }
        if ($place->isArea()) {
            return $this->regions->data($place->plz);
        }

        return $this->aggregates->findByPlz($place->plz)?->data;
    }

    /**
     * @return array{pv: array{installedKwp: float, unitCount: int, addedKwpThisYear: float, addedUnitsThisYear: int}, storage: array{capacityKwh: float, unitCount: int, addedKwhThisYear: float, addedUnitsThisYear: int}}|null
     */
    public function totals(Place $place, int $year): ?array
    {
        $aggregate = $this->aggregate($place);
        if (null === $aggregate) {
            return null;
        }
        $pv = Aggregate::section($aggregate, 'pv');
        $storage = Aggregate::section($aggregate, 'storage');
        $pvOperating = Aggregate::section($pv, 'operating');
        $pvYear = Aggregate::section(Aggregate::section($pv, 'operatingByYear'), (string) $year);
        $storageOperating = Aggregate::section($storage, 'operating');
        $storageYear = Aggregate::section(Aggregate::section($storage, 'operatingByYear'), (string) $year);

        return [
            'pv' => [
                'installedKwp' => round(Aggregate::float($pvOperating, 'kwp'), 1),
                'unitCount' => Aggregate::int($pvOperating, 'units'),
                'addedKwpThisYear' => round(Aggregate::float($pvYear, 'kwp'), 1),
                'addedUnitsThisYear' => Aggregate::int($pvYear, 'units'),
            ],
            'storage' => [
                'capacityKwh' => round(Aggregate::float($storageOperating, 'kwh'), 1),
                'unitCount' => Aggregate::int($storageOperating, 'units'),
                'addedKwhThisYear' => round(Aggregate::float($storageYear, 'kwh'), 1),
                'addedUnitsThisYear' => Aggregate::int($storageYear, 'units'),
            ],
        ];
    }

    /**
     * PV and storage buildout per year (without charging, which BuildoutProvider adds).
     *
     * @return list<array{year: int, addedKwp: float, cumulativeKwp: float, addedUnits: int, cumulativeUnits: int, addedStorageKwh: float, cumulativeStorageKwh: float}>|null
     */
    public function buildout(Place $place, int $lastYear): ?array
    {
        $aggregate = $this->aggregate($place);
        if (null === $aggregate) {
            return null;
        }
        $pvEvents = Aggregate::section(Aggregate::section($aggregate, 'pv'), 'buildout');
        $storageEvents = Aggregate::section(Aggregate::section($aggregate, 'storage'), 'buildout');
        if ([] === $pvEvents) {
            return [];
        }
        $years = array_map(intval(...), array_keys($pvEvents + $storageEvents));
        $cumulativeKwp = 0.0;
        $cumulativeUnits = 0;
        $cumulativeStorage = 0.0;
        $result = [];
        for ($year = min($years); $year <= $lastYear; ++$year) {
            $pvEvent = Aggregate::section($pvEvents, (string) $year);
            $storageEvent = Aggregate::section($storageEvents, (string) $year);
            $addedKwp = Aggregate::float($pvEvent, 'addedKwp');
            $addedUnits = Aggregate::int($pvEvent, 'addedUnits');
            $addedStorage = Aggregate::float($storageEvent, 'addedKwh');
            $cumulativeKwp += $addedKwp - Aggregate::float($pvEvent, 'removedKwp');
            $cumulativeUnits += $addedUnits - Aggregate::int($pvEvent, 'removedUnits');
            $cumulativeStorage += $addedStorage - Aggregate::float($storageEvent, 'removedKwh');
            $result[] = [
                'year' => $year,
                'addedKwp' => round($addedKwp, 1),
                'cumulativeKwp' => round($cumulativeKwp, 1),
                'addedUnits' => $addedUnits,
                'cumulativeUnits' => $cumulativeUnits,
                'addedStorageKwh' => round($addedStorage, 1),
                'cumulativeStorageKwh' => round($cumulativeStorage, 1),
            ];
        }

        return $result;
    }

    public function fallbackShare(Place $place): ?float
    {
        $aggregate = $this->aggregate($place);
        if (null === $aggregate) {
            return null;
        }
        $operating = Aggregate::section(Aggregate::section($aggregate, 'pv'), 'operating');
        $total = Aggregate::float($operating, 'kwp');

        return $total > 0.0 ? round(Aggregate::float($operating, 'fallbackKwp') / $total, 4) : 0.0;
    }
}
