<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Resolves SDMX dimension values for a series key (e.g. the region code and its display name).
 */
final class KometValues
{
    /**
     * @param list<string> $parts
     */
    public static function id(KometStructure $structure, string $dimension, array $parts): ?string
    {
        $value = self::value($structure, $dimension, $parts);
        $id = is_array($value) ? $value['id'] ?? null : null;

        return is_string($id) ? $id : null;
    }

    /**
     * @param list<string> $parts
     */
    public static function regionName(KometStructure $structure, array $parts): ?string
    {
        $value = self::value($structure, 'D_REGIONAL_UNIT', $parts);
        if (!is_array($value)) {
            return null;
        }
        $names = $value['names'] ?? null;
        if (is_array($names)) {
            foreach (['de', 'en'] as $language) {
                if (is_string($names[$language] ?? null)) {
                    return $names[$language];
                }
            }
        }
        $name = $value['name'] ?? null;

        return is_string($name) ? $name : null;
    }

    /**
     * @param list<string> $parts
     *
     * @return array<array-key, mixed>|null
     */
    private static function value(KometStructure $structure, string $dimension, array $parts): ?array
    {
        $position = $structure->positions[$dimension] ?? null;
        $index = null === $position ? null : $parts[$position] ?? null;
        if (null === $position || null === $index || !ctype_digit($index)) {
            return null;
        }
        $values = $structure->dimensions[$position]['values'] ?? null;
        $value = is_array($values) ? $values[(int) $index] ?? null : null;

        return is_array($value) ? $value : null;
    }
}
