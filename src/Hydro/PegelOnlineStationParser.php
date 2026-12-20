<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Charging\GeoDistance;

/**
 * Parses the PEGELONLINE station list and keeps only stations with a discharge series in m³/s.
 */
final readonly class PegelOnlineStationParser
{
    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<PegelStation> nearest first
     */
    public function parse(array $data, float $latitude, float $longitude): array
    {
        $items = new PegelOnlineStationItemParser();
        $stations = [];
        foreach ($data as $item) {
            $station = is_array($item) ? $items->parse($item) : null;
            if (null === $station) {
                continue;
            }
            $stations[] = [
                'station' => $station,
                'distance' => GeoDistance::km($latitude, $longitude, $station->latitude, $station->longitude),
            ];
        }
        usort($stations, static fn(array $a, array $b): int => $a['distance'] <=> $b['distance']);

        return array_map(static fn(array $row): PegelStation => $row['station'], $stations);
    }
}
