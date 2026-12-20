<?php

declare(strict_types=1);

namespace App\Hydro;

/**
 * Parses one PEGELONLINE station object.
 */
final readonly class PegelOnlineStationItemParser
{
    /**
     * @param array<array-key, mixed> $item
     */
    public function parse(array $item): ?PegelStation
    {
        $uuid = $item['uuid'] ?? null;
        $shortname = $item['shortname'] ?? null;
        $lat = $item['latitude'] ?? null;
        $lon = $item['longitude'] ?? null;
        if (!is_string($uuid) || '' === $uuid || !is_string($shortname) || !is_numeric($lat) || !is_numeric($lon)) {
            return null;
        }
        if (!$this->hasDischargeSeries($item)) {
            return null;
        }

        return new PegelStation($uuid, $shortname, $this->river($item), (float) $lat, (float) $lon);
    }

    /**
     * @param array<array-key, mixed> $item
     */
    private function river(array $item): string
    {
        $water = $item['water'] ?? null;
        if (is_array($water) && is_string($water['longname'] ?? null)) {
            return $water['longname'];
        }
        if (is_array($water) && is_string($water['shortname'] ?? null)) {
            return $water['shortname'];
        }

        return 'Gewässer';
    }

    /**
     * @param array<array-key, mixed> $item
     */
    private function hasDischargeSeries(array $item): bool
    {
        $series = $item['timeseries'] ?? null;
        if (!is_array($series)) {
            return false;
        }
        foreach ($series as $entry) {
            if (is_array($entry) && 'Q' === ($entry['shortname'] ?? null) && 'm³/s' === ($entry['unit'] ?? null)) {
                return true;
            }
        }

        return false;
    }
}
