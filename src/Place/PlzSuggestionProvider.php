<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Repository\PlaceRepository;

/**
 * Type-ahead suggestions from the known postal-code places and the bundled PLZ directory (without regions).
 */
final readonly class PlzSuggestionProvider
{
    public function __construct(
        private PlaceRepository $places,
        private PlzDirectory $directory,
    ) {}

    /**
     * @return list<array{rank: int, kind: string, key: string, name: string, data: array<string, mixed>}>
     */
    public function suggestions(string $query, int $limit): array
    {
        $parsed = new PlzQuery($query);
        $merged = [];
        foreach ($this->places->findAllOrdered() as $place) {
            $directoryEntry = $this->directory->find($place->plz);
            $aliases = array_values(array_unique([
                ...self::aliases($place),
                ...($directoryEntry->aliases ?? []),
            ]));
            $rank = $parsed->rank($place->plz, $place->name, $aliases);
            if (null !== $rank) {
                $matchedLabel = $parsed->matchedLabel($place->name, $aliases);
                $merged[$place->plz] = [
                    'rank' => $rank,
                    'name' => $place->name,
                    'plz' => $place->plz,
                    'data' => [
                        ...$place->toArray(),
                        'displayName' =>
                            null !== $matchedLabel && $matchedLabel !== $place->name
                                ? $matchedLabel
                                : $place->displayName(),
                        'kind' => 'plz',
                        'key' => $place->plz,
                        'level' => 'plz',
                        'known' => true,
                    ],
                ];
            }
        }
        foreach ($this->directory->ranked($query, $limit) as $match) {
            $entry = $match['entry'];
            if (array_key_exists($entry->plz, $merged)) {
                $merged[$entry->plz]['rank'] = min($merged[$entry->plz]['rank'], $match['rank']);
                continue;
            }
            $matchedLabel = $parsed->matchedLabel($entry->name, $entry->aliases);
            $merged[$entry->plz] = [
                'rank' => $match['rank'],
                'name' => $entry->name,
                'plz' => $entry->plz,
                'data' => [
                    ...$entry->toArray(),
                    'displayName' => $matchedLabel ?? $entry->name,
                    'kind' => 'plz',
                    'key' => $entry->plz,
                    'level' => 'plz',
                    'known' => false,
                ],
            ];
        }
        $list = array_values($merged);
        usort($list, self::compare(...));

        $entries = [];
        foreach (array_slice($list, 0, $limit) as $item) {
            $entries[] = [
                'rank' => $item['rank'],
                'kind' => 'plz',
                'key' => $item['plz'],
                'name' => $item['name'],
                'data' => $item['data'],
            ];
        }

        return $entries;
    }

    /**
     * @return list<string>
     */
    private static function aliases(Place $place): array
    {
        return array_values(array_filter(
            [$place->displayName(), $place->district ?? ''],
            static fn(string $label): bool => '' !== $label && $label !== $place->name,
        ));
    }

    /**
     * @param array{rank: int, name: string, plz: string, data: array<string, mixed>} $a
     * @param array{rank: int, name: string, plz: string, data: array<string, mixed>} $b
     */
    private static function compare(array $a, array $b): int
    {
        $keyA = [$a['rank'], $a['rank'] <= 1 ? 0 : mb_strlen($a['name']), $a['plz']];
        $keyB = [$b['rank'], $b['rank'] <= 1 ? 0 : mb_strlen($b['name']), $b['plz']];

        return $keyA <=> $keyB;
    }
}
