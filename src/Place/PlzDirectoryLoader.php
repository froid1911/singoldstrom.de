<?php

declare(strict_types=1);

namespace App\Place;

use RuntimeException;

/**
 * Reads the bundled German postal code directory (resources/plz/places.json).
 */
final class PlzDirectoryLoader
{
    public function __construct(
        private readonly string $file,
    ) {}

    /**
     * @return array<string, PlzEntryData>
     */
    public function load(): array
    {
        $json = is_file($this->file) ? file_get_contents($this->file) : false;
        if (false === $json) {
            throw new RuntimeException(sprintf('PLZ directory not found: %s', $this->file));
        }
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $raw = is_array($decoded) && is_array($decoded['places'] ?? null) ? $decoded['places'] : [];
        $places = [];
        foreach ($raw as $plz => $entry) {
            $plz = (string) $plz;
            if (1 === preg_match('/^\d{5}$/', $plz) && is_array($entry)) {
                $places[$plz] = PlzEntryData::fromArray($plz, $entry);
            }
        }

        return $places;
    }
}
