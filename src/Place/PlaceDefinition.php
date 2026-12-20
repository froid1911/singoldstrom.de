<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use RuntimeException;

/**
 * Place configuration needed by the extraction commands, which run without a database (GitHub Actions).
 */
final readonly class PlaceDefinition
{
    /**
     * @param list<string> $postalCodes
     */
    public function __construct(
        public string $plz,
        public string $name,
        public ?string $municipalityKey,
        public array $postalCodes,
        public float $latitude,
        public float $longitude,
    ) {}

    public static function fromPlace(Place $place): self
    {
        return new self(
            $place->plz,
            $place->name,
            $place->municipalityKey,
            $place->postalCodes,
            $place->latitude,
            $place->longitude,
        );
    }

    /**
     * @param array<array-key, mixed> $data one entry of the /api/internal/places response
     */
    public static function fromArray(array $data): self
    {
        $plz = $data['plz'] ?? null;
        $name = $data['name'] ?? null;
        $lat = $data['latitude'] ?? null;
        $lon = $data['longitude'] ?? null;
        if (
            !is_string($plz)
            || 1 !== preg_match('/^\d{5}$/', $plz)
            || !is_string($name)
            || '' === $name
            || !is_numeric($lat)
            || !is_numeric($lon)
        ) {
            throw new RuntimeException('Invalid place entry in places file.');
        }
        $key = $data['municipalityKey'] ?? null;
        $postalCodes = is_array($data['postalCodes'] ?? null)
            ? array_values(array_filter($data['postalCodes'], is_string(...)))
            : [];

        return new self(
            $plz,
            $name,
            is_string($key) && '' !== $key ? $key : null,
            [] === $postalCodes ? [$plz] : $postalCodes,
            (float) $lat,
            (float) $lon,
        );
    }

    /**
     * @return array{plz: string, name: string, municipalityKey: ?string, postalCodes: list<string>, latitude: float, longitude: float}
     */
    public function toArray(): array
    {
        return [
            'plz' => $this->plz,
            'name' => $this->name,
            'municipalityKey' => $this->municipalityKey,
            'postalCodes' => $this->postalCodes,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
