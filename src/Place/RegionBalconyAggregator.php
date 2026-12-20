<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Accumulates the balcony PV section of region aggregates.
 */
final class RegionBalconyAggregator
{
    private int $units = 0;
    private float $kwp = 0.0;
    /** @var array<int|string, array{added: int, value: float}> */
    private array $byYear = [];
    /** @var array<int|string, int> */
    private array $operatingByYear = [];

    /**
     * @param array<array-key, mixed> $balcony
     */
    public function add(array $balcony): void
    {
        $operating = Aggregate::section($balcony, 'operating');
        $this->units += Aggregate::int($operating, 'units');
        $this->kwp += Aggregate::float($operating, 'kwp');
        foreach (Aggregate::section($balcony, 'byYear') as $year => $row) {
            if (!is_array($row)) {
                continue;
            }
            $current = $this->byYear[$year] ?? ['added' => 0, 'value' => 0.0];
            $this->byYear[$year] = [
                'added' => $current['added'] + Aggregate::int($row, 'added'),
                'value' => $current['value'] + Aggregate::float($row, 'kwp'),
            ];
        }
        foreach (Aggregate::section($balcony, 'operatingByYear') as $year => $count) {
            if (!is_numeric($count)) {
                continue;
            }

            $this->operatingByYear[$year] = ($this->operatingByYear[$year] ?? 0) + (int) $count;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function result(): array
    {
        ksort($this->byYear, SORT_NUMERIC);
        ksort($this->operatingByYear, SORT_NUMERIC);
        $byYear = [];
        foreach ($this->byYear as $year => $row) {
            $byYear[$year] = ['added' => $row['added'], 'kwp' => round($row['value'], 1)];
        }

        return [
            'operating' => ['units' => $this->units, 'kwp' => round($this->kwp, 1)],
            'byYear' => $byYear,
            'operatingByYear' => $this->operatingByYear,
        ];
    }
}
