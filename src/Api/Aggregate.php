<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Type-safe access to the JSON aggregates of place_aggregate (decoded arrays of mixed).
 */
final class Aggregate
{
    /**
     * @return array<array-key, mixed>
     */
    public static function section(mixed $data, string $key): array
    {
        if (!is_array($data)) {
            return [];
        }
        $value = $data[$key] ?? null;

        return is_array($value) ? $value : [];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function float(array $data, string $key): float
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function text(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && '' !== $value ? $value : null;
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    public static function list(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }
        $list = [];
        foreach ($data as $item) {
            if (!is_array($item)) {
                continue;
            }

            $list[] = $item;
        }

        return $list;
    }
}
