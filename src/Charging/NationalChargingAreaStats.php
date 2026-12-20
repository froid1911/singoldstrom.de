<?php

declare(strict_types=1);

namespace App\Charging;

use App\Enum\ChargingType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * SQL aggregates of the nationwide charging register for areas (all stations whose postal code belongs to the area).
 */
final readonly class NationalChargingAreaStats
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @param list<string>|null $postalCodes null means all of Germany
     *
     * @return array{stationCount: int, chargePointCount: int, fastChargePointCount: int}
     */
    public function counts(?array $postalCodes): array
    {
        if ([] === $postalCodes) {
            return ['stationCount' => 0, 'chargePointCount' => 0, 'fastChargePointCount' => 0];
        }
        $sql =
            'SELECT COUNT(*) AS station_count, COALESCE(SUM(charge_point_count), 0) AS charge_points, '
            . 'COALESCE(SUM(CASE WHEN type = ? THEN charge_point_count ELSE 0 END), 0) AS fast_points '
            . 'FROM national_charging_station '
            . self::where($postalCodes);
        $row = $this->fetch($sql, [ChargingType::Fast->value, ...($postalCodes ?? [])]);

        return [
            'stationCount' => self::int($row['station_count'] ?? null),
            'chargePointCount' => self::int($row['charge_points'] ?? null),
            'fastChargePointCount' => self::int($row['fast_points'] ?? null),
        ];
    }

    /**
     * @param list<string>|null $postalCodes null means all of Germany
     *
     * @return array{stationCount: int, chargePointCount: int, fastChargePointCount: int, totalPowerKw: float, addedChargePointsThisYear: int}
     */
    public function summary(?array $postalCodes, int $year): array
    {
        if ([] === $postalCodes) {
            return [
                'stationCount' => 0,
                'chargePointCount' => 0,
                'fastChargePointCount' => 0,
                'totalPowerKw' => 0.0,
                'addedChargePointsThisYear' => 0,
            ];
        }
        $sql =
            'SELECT COUNT(*) AS station_count, COALESCE(SUM(charge_point_count), 0) AS charge_points, '
            . 'COALESCE(SUM(CASE WHEN type = ? THEN charge_point_count ELSE 0 END), 0) AS fast_points, '
            . 'COALESCE(SUM(total_power_kw), 0) AS power_kw, '
            . 'COALESCE(SUM(CASE WHEN commissioned_at >= ? AND commissioned_at < ? THEN charge_point_count ELSE 0 END), 0) AS added_points '
            . 'FROM national_charging_station '
            . self::where($postalCodes);
        $params = [
            ChargingType::Fast->value,
            sprintf('%04d-01-01', $year),
            sprintf('%04d-01-01', $year + 1),
            ...($postalCodes ?? []),
        ];
        $row = $this->fetch($sql, $params);

        return [
            'stationCount' => self::int($row['station_count'] ?? null),
            'chargePointCount' => self::int($row['charge_points'] ?? null),
            'fastChargePointCount' => self::int($row['fast_points'] ?? null),
            'totalPowerKw' => round(is_numeric($row['power_kw'] ?? null) ? (float) $row['power_kw'] : 0.0, 1),
            'addedChargePointsThisYear' => self::int($row['added_points'] ?? null),
        ];
    }

    /**
     * @param list<string>|null $postalCodes null means all of Germany
     *
     * @return array<int, array{kw: float, points: int}>
     */
    public function byYear(?array $postalCodes): array
    {
        if ([] === $postalCodes) {
            return [];
        }
        $sql =
            'SELECT YEAR(commissioned_at) AS year, COALESCE(SUM(total_power_kw), 0) AS kw, '
            . 'COALESCE(SUM(charge_point_count), 0) AS points FROM national_charging_station '
            . 'WHERE commissioned_at IS NOT NULL '
            . (null === $postalCodes ? '' : 'AND postal_code IN (' . self::placeholders($postalCodes) . ') ')
            . 'GROUP BY YEAR(commissioned_at) ORDER BY year';
        $years = [];
        foreach ($this->entityManager->getConnection()->fetchAllAssociative($sql, $postalCodes ?? []) as $row) {
            $years[(int) $row['year']] = [
                'kw' => is_numeric($row['kw']) ? (float) $row['kw'] : 0.0,
                'points' => is_numeric($row['points']) ? (int) $row['points'] : 0,
            ];
        }

        return $years;
    }

    /**
     * @param list<string>|null $postalCodes
     */
    private static function where(?array $postalCodes): string
    {
        return null === $postalCodes ? '' : 'WHERE postal_code IN (' . self::placeholders($postalCodes) . ')';
    }

    /**
     * @param list<string> $postalCodes
     */
    private static function placeholders(array $postalCodes): string
    {
        return implode(', ', array_fill(0, count($postalCodes), '?'));
    }

    /**
     * @param list<float|int|string> $params
     *
     * @return array<string, mixed>
     */
    private function fetch(string $sql, array $params): array
    {
        $row = $this->entityManager->getConnection()->fetchAssociative($sql, $params);

        return false === $row ? [] : $row;
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
