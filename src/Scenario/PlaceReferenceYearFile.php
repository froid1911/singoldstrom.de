<?php

declare(strict_types=1);

namespace App\Scenario;

/**
 * Reads a cached per-place reference year file and attaches its fingerprint.
 */
final class PlaceReferenceYearFile
{
    /**
     * @return array{year: int, pvPerKwp: list<float>, consumptionKw: list<float>, windPerKw: ?list<float>, fingerprint: ?string}|null
     */
    public static function read(string $path, int $year): ?array
    {
        $data = new ReferenceYear($path)->load();
        if (null === $data || $data['year'] !== $year) {
            return null;
        }
        $raw = json_decode((string) file_get_contents($path), true);
        $fingerprint = is_array($raw) && is_string($raw['fingerprint'] ?? null) ? $raw['fingerprint'] : null;

        return [...$data, 'fingerprint' => $fingerprint];
    }
}
