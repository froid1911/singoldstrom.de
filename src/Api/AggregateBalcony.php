<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Balcony-unit figures from the nationwide per-postal-code aggregate (same privacy rules as BalconyProvider).
 */
final readonly class AggregateBalcony
{
    public function __construct(
        private int $minGroup,
    ) {}

    /**
     * @param array<string, mixed> $aggregate
     *
     * @return array{units: int, kwp: ?float, shareOfUnits: float, addedThisYear: int, minGroup: int, byYear: list<array{year: int, added: int, addedKwp: ?float}>}
     */
    public function balcony(array $aggregate, int $current): array
    {
        $pv = Aggregate::section($aggregate, 'pv');
        $balcony = Aggregate::section($pv, 'balcony');
        $units = Aggregate::int(Aggregate::section($balcony, 'operating'), 'units');
        $kwp = Aggregate::float(Aggregate::section($balcony, 'operating'), 'kwp');
        $years = $this->years($aggregate);
        $operatingPv = Aggregate::int(Aggregate::section($pv, 'operating'), 'units');

        $byYear = [];
        if ([] !== $years) {
            for ($year = min(array_keys($years)); $year <= $current; ++$year) {
                $byYear[] = ['year' => $year, ...$this->row($years[$year] ?? null)];
            }
        }

        return [
            'units' => $units,
            'kwp' => $this->hidden($aggregate, $units, $years) ? null : round($kwp, 1),
            'shareOfUnits' => $operatingPv > 0 ? round($units / $operatingPv, 4) : 0.0,
            'addedThisYear' => $this->row($years[$current] ?? null)['added'],
            'minGroup' => $this->minGroup,
            'byYear' => $byYear,
        ];
    }

    /**
     * @param array<string, mixed> $aggregate
     *
     * @return array{added: int, addedKwp: ?float}
     */
    public function addedInYear(array $aggregate, int $year): array
    {
        return $this->row($this->years($aggregate)[$year] ?? null);
    }

    /**
     * @param array<string, mixed> $aggregate
     *
     * @return array<int, array{added: int, kwp: float}>
     */
    private function years(array $aggregate): array
    {
        $balcony = Aggregate::section(Aggregate::section($aggregate, 'pv'), 'balcony');
        $raw = Aggregate::section($balcony, 'byYear');
        $years = [];
        foreach (array_keys($raw) as $year) {
            $item = Aggregate::section($raw, (string) $year);
            $years[(int) $year] = [
                'added' => Aggregate::int($item, 'added'),
                'kwp' => Aggregate::float($item, 'kwp'),
            ];
        }

        return $years;
    }

    /**
     * @param array<string, mixed> $aggregate
     * @param array<int, array{added: int, kwp: float}> $years
     */
    private function hidden(array $aggregate, int $units, array $years): bool
    {
        if ($units < $this->minGroup) {
            return true;
        }
        $balcony = Aggregate::section(Aggregate::section($aggregate, 'pv'), 'balcony');
        $hidden = 0;
        foreach (Aggregate::section($balcony, 'operatingByYear') as $year => $count) {
            if (null !== $this->row($years[(int) $year] ?? null)['addedKwp']) {
                continue;
            }

            $hidden += is_numeric($count) ? (int) $count : 0;
        }

        return $hidden > 0 && $hidden < $this->minGroup;
    }

    /**
     * @param array{added: int, kwp: float}|null $row
     *
     * @return array{added: int, addedKwp: ?float}
     */
    private function row(?array $row): array
    {
        $added = $row['added'] ?? 0;

        return [
            'added' => $added,
            'addedKwp' => null !== $row && $added >= $this->minGroup ? round($row['kwp'], 1) : null,
        ];
    }
}
