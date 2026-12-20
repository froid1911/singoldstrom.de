<?php

declare(strict_types=1);

namespace App\Place;

/**
 * One postal code entry of the bundled German PLZ directory (GeoNames, CC BY 4.0).
 */
final readonly class PlzDirectoryEntry
{
    /**
     * @param list<string> $aliases
     */
    public function __construct(
        public string $plz,
        public string $name,
        public ?string $state,
        public float $latitude,
        public float $longitude,
        public array $aliases = [],
    ) {}

    public function toGeocodedPlace(): GeocodedPlace
    {
        return new GeocodedPlace($this->name, $this->latitude, $this->longitude, null, $this->state);
    }

    /**
     * @return array{plz: string, name: string, displayName: string, district: null, state: ?string, latitude: float, longitude: float, isDefault: bool}
     */
    public function toArray(): array
    {
        return [
            'plz' => $this->plz,
            'name' => $this->name,
            'displayName' => $this->name,
            'district' => null,
            'state' => $this->state,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'isDefault' => false,
        ];
    }
}
