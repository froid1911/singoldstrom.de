<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Accumulates a year or category keyed {value, units} table from per-postal-code aggregate sections.
 */
final class RegionPairMap
{
    /** @var array<int|string, array{value: float, units: int}> */
    private array $rows = [];

    /**
     * @param array<array-key, mixed> $section
     */
    public function add(array $section, string $valueKey): void
    {
        foreach ($section as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            $current = $this->rows[$key] ?? ['value' => 0.0, 'units' => 0];
            $this->rows[$key] = [
                'value' => $current['value'] + Aggregate::float($row, $valueKey),
                'units' => $current['units'] + Aggregate::int($row, 'units'),
            ];
        }
    }

    /**
     * @return array<int|string, mixed>
     */
    public function result(string $valueKey): array
    {
        ksort($this->rows);
        $out = [];
        foreach ($this->rows as $key => $row) {
            $out[$key] = [$valueKey => round($row['value'], 1), 'units' => $row['units']];
        }

        return $out;
    }
}
