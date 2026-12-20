<?php

declare(strict_types=1);

namespace App\Place;

use App\Enum\PlaceKind;

/**
 * One region of the bundled directory (Deutschland, Bundesländer, Kreise/kreisfreie Städte, Berliner Bezirke).
 */
final readonly class RegionEntry
{
    /**
     * @param list<string> $postalCodes
     */
    public function __construct(
        public string $key,
        public PlaceKind $kind,
        public string $name,
        public string $displayName,
        public ?string $district,
        public ?string $state,
        public float $latitude,
        public float $longitude,
        public ?string $parent,
        public array $postalCodes,
    ) {}

    public function plzCount(): int
    {
        return count($this->postalCodes);
    }

    /**
     * @return array{kind: string, key: string, level: string, name: string, displayName: string, district: ?string, state: ?string, latitude: float, longitude: float, isDefault: bool, known: bool, plzCount: int}
     */
    public function toSearchArray(): array
    {
        return [
            'kind' => 'area',
            'key' => $this->key,
            'level' => $this->kind->value,
            'name' => $this->name,
            'displayName' => $this->displayName,
            'district' => $this->district,
            'state' => $this->state,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'isDefault' => false,
            'known' => false,
            'plzCount' => $this->plzCount(),
        ];
    }
}
