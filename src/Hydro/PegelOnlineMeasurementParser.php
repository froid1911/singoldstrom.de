<?php

declare(strict_types=1);

namespace App\Hydro;

use DateTimeImmutable;
use RuntimeException;

/**
 * Parses PEGELONLINE discharge measurements into UTC timestamps.
 */
final readonly class PegelOnlineMeasurementParser
{
    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<int, float> unix timestamp (UTC) => m³/s
     */
    public function parse(array $data): array
    {
        $flows = [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                continue;
            }
            $timestamp = $row['timestamp'] ?? null;
            $value = $row['value'] ?? null;
            if (!is_string($timestamp) || !is_int($value) && !is_float($value)) {
                continue;
            }
            $flows[new DateTimeImmutable($timestamp)->getTimestamp()] = (float) $value;
        }
        if ([] === $flows) {
            throw new RuntimeException('PEGELONLINE station has no valid discharge rows');
        }
        ksort($flows);

        return $flows;
    }
}
