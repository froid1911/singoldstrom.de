<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Estimation\OrientationMapper;
use App\Mastr\CatalogMapper;

/**
 * Collects the per-postal-code statistics (solar, storage, hydropower) while streaming the MaStR export.
 */
final class StatisticsCollector
{
    /** @var array<int|string, SolarStats> */
    private array $solar = [];
    /** @var array<int|string, StorageStats> */
    private array $storage = [];
    /** @var array<int|string, HydroStats> */
    private array $hydro = [];
    private int $solarCount = 0;
    private int $storageCount = 0;
    private int $hydroCount = 0;
    private int $skipped = 0;

    /**
     * @param array<string, string> $fields
     */
    public function addSolar(array $fields, CatalogMapper $mapper, OrientationMapper $orientations): void
    {
        ++$this->solarCount;
        $plz = StatsFormat::plz($fields['Postleitzahl'] ?? null);
        if (null === $plz) {
            ++$this->skipped;

            return;
        }
        ($this->solar[$plz] ??= new SolarStats())->add($fields, $mapper, $orientations);
    }

    /**
     * @param array<string, string> $fields
     */
    public function addStorage(array $fields, CatalogMapper $mapper, float $capacityKwh): void
    {
        ++$this->storageCount;
        $plz = StatsFormat::plz($fields['Postleitzahl'] ?? null);
        if (null === $plz) {
            ++$this->skipped;

            return;
        }
        ($this->storage[$plz] ??= new StorageStats())->add($fields, $mapper, $capacityKwh);
    }

    /**
     * @param array<string, string> $fields
     */
    public function addHydro(array $fields, CatalogMapper $mapper): void
    {
        ++$this->hydroCount;
        $plz = StatsFormat::plz($fields['Postleitzahl'] ?? null);
        if (null === $plz) {
            ++$this->skipped;

            return;
        }
        ($this->hydro[$plz] ??= new HydroStats())->add($fields, $mapper);
    }

    /**
     * @param array<int|string, list<array<string, mixed>>> $pointsByPlz
     *
     * @return array{solar: int, storage: int, hydro: int, skippedWithoutPlz: int, places: int, points: int}
     */
    public function stats(array $pointsByPlz): array
    {
        return [
            'solar' => $this->solarCount,
            'storage' => $this->storageCount,
            'hydro' => $this->hydroCount,
            'skippedWithoutPlz' => $this->skipped,
            'places' => count($this->postalCodes()),
            'points' => array_sum(array_map(count(...), $pointsByPlz)),
        ];
    }

    /**
     * @param array<int|string, list<array<string, mixed>>> $pointsByPlz
     *
     * @return array<string, array<string, mixed>>
     */
    public function toArray(array $pointsByPlz): array
    {
        $out = [];
        foreach ($this->postalCodes() as $plz) {
            $key = (string) $plz;
            $out[$key] = [
                'pv' => ($this->solar[$plz] ?? new SolarStats())->toArray(),
                'storage' => ($this->storage[$plz] ?? new StorageStats())->toArray(),
                'hydro' => ($this->hydro[$plz] ?? new HydroStats())->toArray(),
                'points' => $pointsByPlz[$plz] ?? [],
            ];
        }

        return $out;
    }

    /**
     * @return list<int|string>
     */
    private function postalCodes(): array
    {
        $codes = [];
        foreach ([array_keys($this->solar), array_keys($this->storage), array_keys($this->hydro)] as $keys) {
            foreach ($keys as $plz) {
                $codes[$plz] = $plz;
            }
        }
        $list = array_values($codes);
        sort($list);

        return $list;
    }
}
