<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

/**
 * JSON shaping helpers for the per-postal-code aggregates.
 */
final class StatsFormat
{
    /**
     * @param array<int, ValuePair> $pairs
     *
     * @return array<array-key, array<string, float|int>>
     */
    public static function pairs(array $pairs, string $valueKey): array
    {
        ksort($pairs);
        $out = [];
        foreach ($pairs as $key => $pair) {
            $out[(string) $key] = [$valueKey => round($pair->value, 1), 'units' => $pair->units];
        }

        return $out;
    }

    /**
     * @param array<string, ValuePair> $pairs
     *
     * @return array<array-key, array<string, float|int>>
     */
    public static function pairsString(array $pairs, string $valueKey): array
    {
        ksort($pairs);
        $out = [];
        foreach ($pairs as $key => $pair) {
            $out[$key] = [$valueKey => round($pair->value, 1), 'units' => $pair->units];
        }

        return $out;
    }

    /**
     * @param array<int, BuildoutEvent> $events
     *
     * @return array<array-key, array<string, float|int>>
     */
    public static function buildout(array $events, string $unit): array
    {
        ksort($events);
        $out = [];
        foreach ($events as $year => $event) {
            $out[(string) $year] = [
                'added' . $unit => round($event->added, 1),
                'addedUnits' => $event->addedUnits,
                'removed' . $unit => round($event->removed, 1),
                'removedUnits' => $event->removedUnits,
            ];
        }

        return $out;
    }

    /**
     * @param array<int, BalconyYear> $years
     *
     * @return array<array-key, array{added: int, kwp: float}>
     */
    public static function balconyYears(array $years): array
    {
        ksort($years);
        $out = [];
        foreach ($years as $year => $row) {
            $out[(string) $year] = ['added' => $row->added, 'kwp' => round($row->kwp, 1)];
        }

        return $out;
    }

    public static function plz(mixed $value): ?string
    {
        $value = trim(is_string($value) || is_int($value) ? (string) $value : '');

        return 1 === preg_match('/^\d{5}$/', $value) ? $value : null;
    }
}
