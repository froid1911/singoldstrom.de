<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Combines postal-code suggestions with region suggestions (Germany, states, districts/cities, Berlin boroughs).
 */
final readonly class PlaceSearchService
{
    private const int LIMIT = 20;
    private const int PLZ_LIMIT = 8;
    private const int REGION_LIMIT = 15;

    public function __construct(
        private PlzSuggestionProvider $plz,
        private RegionDirectory $regions,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $query): array
    {
        $entries = [...$this->plz->suggestions($query, self::PLZ_LIMIT), ...$this->regionEntries($query)];
        usort($entries, static fn(array $a, array $b): int => self::compare($a, $b));

        return array_column(array_slice($entries, 0, self::LIMIT), 'data');
    }

    /**
     * @return list<array{rank: int, kind: string, key: string, name: string, data: array<string, mixed>}>
     */
    private function regionEntries(string $query): array
    {
        $entries = [];
        foreach ($this->regions->ranked($query, self::REGION_LIMIT) as $match) {
            $entries[] = [
                'rank' => $match['rank'],
                'kind' => 'area',
                'key' => $match['entry']->key,
                'name' => $match['entry']->displayName,
                'data' => $match['entry']->toSearchArray(),
            ];
        }

        return $entries;
    }

    /**
     * @param array{rank: int, kind: string, key: string, name: string, data: array<string, mixed>} $a
     * @param array{rank: int, kind: string, key: string, name: string, data: array<string, mixed>} $b
     */
    private static function compare(array $a, array $b): int
    {
        return self::key($a) <=> self::key($b);
    }

    /**
     * @param array{rank: int, kind: string, key: string, name: string, data: array<string, mixed>} $entry
     *
     * @return array{int, int, int, string}
     */
    private static function key(array $entry): array
    {
        return [
            $entry['rank'],
            'area' === $entry['kind'] ? 0 : 1,
            $entry['rank'] <= 1 && 'plz' === $entry['kind'] ? 0 : mb_strlen($entry['name']),
            $entry['key'],
        ];
    }
}
