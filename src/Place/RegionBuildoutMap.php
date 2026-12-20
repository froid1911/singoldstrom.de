<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Accumulates yearly additions/removals of PV capacity or storage capacity.
 */
final class RegionBuildoutMap
{
    /** @var array<int|string, array{added: float, addedUnits: int, removed: float, removedUnits: int}> */
    private array $rows = [];

    /**
     * @param array<array-key, mixed> $section
     */
    public function add(array $section, string $unit): void
    {
        foreach ($section as $year => $row) {
            if (!is_array($row)) {
                continue;
            }
            $current = $this->rows[$year] ?? ['added' => 0.0, 'addedUnits' => 0, 'removed' => 0.0, 'removedUnits' => 0];
            $this->rows[$year] = [
                'added' => $current['added'] + Aggregate::float($row, 'added' . $unit),
                'addedUnits' => $current['addedUnits'] + Aggregate::int($row, 'addedUnits'),
                'removed' => $current['removed'] + Aggregate::float($row, 'removed' . $unit),
                'removedUnits' => $current['removedUnits'] + Aggregate::int($row, 'removedUnits'),
            ];
        }
    }

    /**
     * @return array<int|string, mixed>
     */
    public function result(string $unit): array
    {
        ksort($this->rows);
        $out = [];
        foreach ($this->rows as $year => $row) {
            $out[$year] = [
                'added' . $unit => round($row['added'], 1),
                'addedUnits' => $row['addedUnits'],
                'removed' . $unit => round($row['removed'], 1),
                'removedUnits' => $row['removedUnits'],
            ];
        }

        return $out;
    }
}
