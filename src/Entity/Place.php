<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\PlaceKind;
use App\Place\PlaceState;
use App\Repository\PlaceRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A municipality or postal-code area whose data the dashboard shows. The default place (Schwabmünchen) comes from
 * app.city.*; other places are created on demand from a German postal code (app: "seine PLZ eingeben").
 */
#[ORM\Entity(repositoryClass: PlaceRepository::class)]
#[ORM\Table(name: 'place')]
#[ORM\UniqueConstraint(name: 'uniq_place_plz', columns: ['plz'])]
class Place
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    /** Five-digit German postal code (?plz=10317) or region key (?area=stadt-berlin) */
    #[ORM\Column(length: 64)]
    public private(set) string $plz;

    #[ORM\Column(length: 16, enumType: PlaceKind::class, options: ['default' => 'plz'])]
    public private(set) PlaceKind $kind = PlaceKind::Plz;

    /** Municipality (or city-state) name, e.g. "Schwabmünchen" or "Berlin" */
    #[ORM\Column(length: 100)]
    public private(set) string $name;

    /** District or suburb, e.g. "Lichtenberg" for Berlin 10317; null when the place is the municipality itself */
    #[ORM\Column(length: 100, nullable: true)]
    public private(set) ?string $district = null;

    #[ORM\Column(length: 100, nullable: true)]
    public private(set) ?string $state = null;

    #[ORM\Column(length: 2, nullable: true)]
    public private(set) ?string $stateCode = null;

    /** Region key for areas (e.g. stadt-berlin); null for postal-code places */
    #[ORM\Column(length: 64, nullable: true, unique: true)]
    public private(set) ?string $regionKey = null;

    /** City centre, used for Open-Meteo and the charging station radius */
    #[ORM\Column]
    public private(set) float $latitude;

    #[ORM\Column]
    public private(set) float $longitude;

    /** Amtlicher Gemeindeschlüssel (AGS), only known for places configured in app.city / app.ev_share */
    #[ORM\Column(length: 12, nullable: true)]
    public private(set) ?string $municipalityKey = null;

    /** @var list<string> Postal codes matched against the MaStR data (always contains the place's own PLZ) */
    #[ORM\Column(type: Types::JSON)]
    public private(set) array $postalCodes = [];

    #[ORM\Column(options: ['default' => false])]
    public private(set) bool $isDefault = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $createdAt;

    /**
     * @param list<string> $postalCodes
     */
    public function __construct(
        string $plz,
        string $name,
        float $latitude,
        float $longitude,
        DateTimeImmutable $createdAt,
        ?string $district = null,
        ?string $state = null,
        ?string $municipalityKey = null,
        array $postalCodes = [],
        bool $isDefault = false,
        PlaceKind $kind = PlaceKind::Plz,
        ?string $regionKey = null,
        ?string $stateCode = null,
    ) {
        $this->plz = $plz;
        $this->kind = $kind;
        $this->name = $name;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->createdAt = $createdAt;
        $this->district = $district;
        $this->state = $state;
        $this->stateCode = $stateCode ?? PlaceState::code($state);
        $this->regionKey = $regionKey;
        $this->municipalityKey = $municipalityKey;
        $this->postalCodes = [] === $postalCodes ? [$plz] : array_values(array_unique($postalCodes));
        $this->isDefault = $isDefault;
    }

    public function isArea(): bool
    {
        return $this->kind->isArea();
    }

    /** Stores a dynamically resolved municipality key once; configured keys stay untouched. */
    public function rememberMunicipalityKey(string $municipalityKey): void
    {
        if (null === $this->municipalityKey || '' === $this->municipalityKey) {
            $this->municipalityKey = $municipalityKey;
        }
    }

    /** Fills in the state of an existing default place created before app.city.state was configured. */
    public function rememberState(string $state): void
    {
        if (null === $this->state || '' === $this->state) {
            $this->state = $state;
        }
        $this->stateCode ??= PlaceState::code($this->state);
    }

    public function rememberRegionKey(string $regionKey): void
    {
        if (null === $this->regionKey || '' === $this->regionKey) {
            $this->regionKey = $regionKey;
        }
    }

    /**
     * Human-readable place for headings: "Schwabmünchen", or "Berlin-Lichtenberg" for districts of a city.
     */
    public function displayName(): string
    {
        if (null === $this->district || $this->district === $this->name || str_contains($this->name, $this->district)) {
            return $this->name;
        }

        return $this->name . '-' . $this->district;
    }

    /**
     * @return array{plz: string, name: string, displayName: string, district: ?string, state: ?string, latitude: float, longitude: float, isDefault: bool}
     */
    public function toArray(): array
    {
        return [
            'plz' => $this->plz,
            'name' => $this->name,
            'displayName' => $this->displayName(),
            'district' => $this->district,
            'state' => $this->state,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'isDefault' => $this->isDefault,
        ];
    }
}
