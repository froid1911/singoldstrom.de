<?php

declare(strict_types=1);

namespace App\Place;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Bundled German postal code directory (GeoNames, CC BY 4.0): instant lookup, type-ahead search (postal code or
 * place name) and nearest-place lookup for the browser geolocation, without any external request.
 */
final class PlzDirectory
{
    private const float EARTH_RADIUS_KM = 6371.0;

    /** @var array<string, PlzEntryData>|null */
    private ?array $places = null;

    /** @var PlzDirectoryLoader */
    private readonly PlzDirectoryLoader $loader;

    public function __construct(#[Autowire('%kernel.project_dir%/resources/plz/places.json')] string $file)
    {
        $this->loader = new PlzDirectoryLoader($file);
    }

    public function find(string $plz): ?PlzDirectoryEntry
    {
        $entry = $this->entries()[$plz] ?? null;

        return $entry?->toEntry();
    }

    /**
     * @return list<PlzDirectoryEntry>
     */
    public function search(string $query, int $limit = 8): array
    {
        return array_map(static fn(array $match): PlzDirectoryEntry => $match['entry'], $this->ranked($query, $limit));
    }

    /**
     * @return list<array{rank: int, entry: PlzDirectoryEntry}>
     */
    public function ranked(string $query, int $limit = 8): array
    {
        if (mb_strlen(trim($query)) < 2 || $limit < 1) {
            return [];
        }
        $parsed = new PlzQuery($query);
        $matches = [];
        foreach ($this->entries() as $plz => $entry) {
            $plz = (string) $plz;
            $rank = $parsed->rank($plz, $entry->name, $entry->aliases);
            if (null !== $rank) {
                $matches[] = ['rank' => $rank, 'plz' => $plz, 'name' => $entry->name, 'entry' => $entry];
            }
        }
        usort($matches, static function (array $a, array $b): int {
            $keyA = [$a['rank'], $a['rank'] <= 1 ? $a['plz'] : mb_strlen($a['name']), $a['plz']];
            $keyB = [$b['rank'], $b['rank'] <= 1 ? $b['plz'] : mb_strlen($b['name']), $b['plz']];

            return $keyA <=> $keyB;
        });

        return array_map(
            static fn(array $match): array => ['rank' => $match['rank'], 'entry' => $match['entry']->toEntry()],
            array_slice($matches, 0, $limit),
        );
    }

    /**
     * Whether a known place matches a query (uses the place's own labels, e.g. a district name from Nominatim).
     *
     * @param list<string> $labels
     */
    public static function matches(string $plz, array $labels, string $query): bool
    {
        if (mb_strlen(trim($query)) < 2) {
            return false;
        }

        return new PlzQuery($query)->matches($plz, $labels);
    }

    /**
     * Nearest postal code to the given coordinates (null if no German postal code is within $maxKm).
     */
    public function nearest(float $latitude, float $longitude, float $maxKm = 10.0): ?PlzDirectoryEntry
    {
        $best = null;
        $bestDistance = $maxKm;
        foreach ($this->entries() as $entry) {
            if (abs($entry->latitude - $latitude) > 0.3) {
                continue;
            }
            $distance = self::distanceKm($latitude, $longitude, $entry->latitude, $entry->longitude);
            if ($distance <= $bestDistance) {
                $bestDistance = $distance;
                $best = $entry;
            }
        }

        return $best?->toEntry();
    }

    private static function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + (cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2));
        $a = max(0.0, min(1.0, $a));

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * @return array<string, PlzEntryData>
     */
    private function entries(): array
    {
        return $this->places ??= $this->loader->load();
    }
}
