<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Dimension metadata of the KomET SDMX JSON message: positions, dimensions and time periods.
 */
final readonly class KometStructure
{
    private const array REQUIRED = [
        'FREQUENCY',
        'D_REGIONAL_UNIT',
        'D_MUNICIPAL_SECTOR',
        'D_ENERGY_SOURCES',
        'D_INDICATOR',
        'D_UNIT',
    ];

    /**
     * @param array<array-key, mixed> $dimensions
     * @param array<string, int> $positions
     * @param list<string> $times
     */
    public function __construct(
        public array $dimensions,
        public array $positions,
        public array $times,
    ) {}

    /**
     * @param array<array-key, mixed> $payload
     */
    public static function fromPayload(array $payload): ?self
    {
        $data = $payload['data'] ?? null;
        if (!is_array($data)) {
            return null;
        }
        $structure = $data['structure'] ?? null;
        $dimensions = is_array($structure) ? $structure['dimensions']['series'] ?? null : null;
        $observation = is_array($structure) ? $structure['dimensions']['observation'] ?? null : null;
        if (!is_array($dimensions) || !is_array($observation)) {
            return null;
        }
        $positions = [];
        foreach ($dimensions as $position => $dimension) {
            if (!(is_array($dimension) && is_string($dimension['id'] ?? null))) {
                continue;
            }

            $positions[$dimension['id']] = (int) $position;
        }
        foreach (self::REQUIRED as $required) {
            if (!array_key_exists($required, $positions)) {
                return null;
            }
        }

        return new self($dimensions, $positions, self::times($observation));
    }

    public function time(int $index): ?string
    {
        return $this->times[$index] ?? null;
    }

    /**
     * @param array<array-key, mixed> $observation
     *
     * @return list<string>
     */
    private static function times(array $observation): array
    {
        $first = $observation[0] ?? null;
        $values = is_array($first) ? $first['values'] ?? null : null;
        if (!is_array($values)) {
            return [];
        }
        $times = [];
        foreach ($values as $value) {
            $times[] = is_array($value) && is_string($value['id'] ?? null) ? $value['id'] : '';
        }

        return $times;
    }
}
