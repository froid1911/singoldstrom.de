<?php

declare(strict_types=1);

namespace App\Place;

use App\Enum\PlaceKind;
use RuntimeException;

/**
 * Reads the bundled region directory (resources/plz/regions.json).
 */
final class RegionDirectoryLoader
{
    public function __construct(
        private readonly string $file,
    ) {}

    /**
     * @return array<string, RegionEntry>
     */
    public function load(): array
    {
        $json = is_file($this->file) ? file_get_contents($this->file) : false;
        if (false === $json) {
            throw new RuntimeException(sprintf('Region directory not found: %s', $this->file));
        }
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $raw = is_array($decoded) && is_array($decoded['regions'] ?? null) ? $decoded['regions'] : [];
        $regions = [];
        foreach ($raw as $key => $entry) {
            $region = is_array($entry) ? self::region((string) $key, $entry) : null;
            if (null !== $region) {
                $regions[$region->key] = $region;
            }
        }

        return $regions;
    }

    /**
     * @param array<array-key, mixed> $entry
     */
    private static function region(string $key, array $entry): ?RegionEntry
    {
        if (1 !== preg_match('/^[a-z0-9-]{2,64}$/', $key)) {
            return null;
        }
        $kind = is_string($entry['level'] ?? null) ? PlaceKind::tryFrom($entry['level']) : null;
        $plz = $entry['plz'] ?? null;
        if (null === $kind || !is_array($plz)) {
            return null;
        }
        /** @var list<string> $postalCodes */
        $postalCodes = array_values(array_filter($plz, is_string(...)));

        return new RegionEntry(
            $key,
            $kind,
            self::text($entry, 'name') ?? $key,
            self::text($entry, 'displayName') ?? self::text($entry, 'name') ?? $key,
            self::text($entry, 'district'),
            self::text($entry, 'state'),
            is_numeric($entry['latitude'] ?? null) ? (float) $entry['latitude'] : 0.0,
            is_numeric($entry['longitude'] ?? null) ? (float) $entry['longitude'] : 0.0,
            self::text($entry, 'parent'),
            $postalCodes,
        );
    }

    /**
     * @param array<array-key, mixed> $entry
     */
    private static function text(array $entry, string $key): ?string
    {
        $value = $entry[$key] ?? null;

        return is_string($value) && '' !== $value ? $value : null;
    }
}
