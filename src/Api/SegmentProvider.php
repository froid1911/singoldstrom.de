<?php

declare(strict_types=1);

namespace App\Api;

use App\Enum\PvLocation;
use App\Enum\PvUsage;
use App\Repository\PvUnitRepository;

/**
 * Operating capacity by usage (Nutzungsbereich) and by kind of installation.
 * Replaces the district view: the MaStR has no district information (see docs/DECISIONS.md).
 */
final readonly class SegmentProvider
{
    public function __construct(
        private PvUnitRepository $pvUnits,
    ) {}

    /**
     * @return array{
     *     totalKwp: float,
     *     usage: list<array{key: string, kwp: float, units: int, share: float}>,
     *     location: list<array{key: string, kwp: float, units: int, share: float}>
     * }
     */
    public function segments(): array
    {
        $units = $this->pvUnits->findOperating();
        $total = array_sum(array_map(static fn($unit): float => $unit->grossKwp, $units));

        $usage = [];
        $location = [];
        foreach ($units as $unit) {
            $usage[$unit->usage->value] = self::add($usage[$unit->usage->value] ?? null, $unit->grossKwp);
            $location[$unit->location->value] = self::add($location[$unit->location->value] ?? null, $unit->grossKwp);
        }

        return [
            'totalKwp' => round($total, 1),
            'usage' => self::rows(
                $usage,
                array_map(static fn(PvUsage $case): string => $case->value, PvUsage::cases()),
                $total,
            ),
            'location' => self::rows(
                $location,
                array_map(static fn(PvLocation $case): string => $case->value, PvLocation::cases()),
                $total,
            ),
        ];
    }

    /**
     * @param array{kwp: float, units: int}|null $row
     *
     * @return array{kwp: float, units: int}
     */
    private static function add(?array $row, float $kwp): array
    {
        return ['kwp' => ($row['kwp'] ?? 0.0) + $kwp, 'units' => ($row['units'] ?? 0) + 1];
    }

    /**
     * @param array<string, array{kwp: float, units: int}> $rows
     * @param list<string> $order
     *
     * @return list<array{key: string, kwp: float, units: int, share: float}>
     */
    private static function rows(array $rows, array $order, float $total): array
    {
        $result = [];
        foreach ($order as $key) {
            if (!array_key_exists($key, $rows)) {
                continue;
            }
            $result[] = [
                'key' => $key,
                'kwp' => round($rows[$key]['kwp'], 1),
                'units' => $rows[$key]['units'],
                'share' => $total > 0 ? round($rows[$key]['kwp'] / $total, 4) : 0.0,
            ];
        }
        usort($result, static fn(array $a, array $b): int => $b['kwp'] <=> $a['kwp']);

        return $result;
    }
}
