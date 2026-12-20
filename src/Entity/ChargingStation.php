<?php

declare(strict_types=1);

namespace App\Entity;

use App\Charging\ChargingStationRecord;
use App\Enum\ChargingType;
use App\Repository\ChargingStationRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChargingStationRepository::class)]
#[ORM\Table(name: 'charging_station')]
#[ORM\UniqueConstraint(name: 'uniq_charging_station_place_external', columns: ['place_id', 'external_id'])]
class ChargingStation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Place::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public private(set) Place $place;

    #[ORM\Column(length: 64)]
    public private(set) string $externalId;

    #[ORM\Column(length: 255)]
    public private(set) string $operator = '';

    #[ORM\Column(length: 255)]
    public private(set) string $street = '';

    #[ORM\Column(length: 10)]
    public private(set) string $postalCode = '';

    #[ORM\Column(length: 100)]
    public private(set) string $city = '';

    #[ORM\Column]
    public private(set) float $latitude = 0.0;

    #[ORM\Column]
    public private(set) float $longitude = 0.0;

    #[ORM\Column(type: Types::FLOAT)]
    public private(set) float $totalPowerKw = 0.0;

    #[ORM\Column]
    public private(set) int $chargePointCount = 1;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    public private(set) array $connectorTypes = [];

    #[ORM\Column(length: 16, enumType: ChargingType::class)]
    public private(set) ChargingType $type = ChargingType::Normal;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public private(set) ?DateTimeImmutable $commissionedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $importedAt;

    public function __construct(string $externalId, DateTimeImmutable $importedAt, Place $place)
    {
        $this->externalId = $externalId;
        $this->importedAt = $importedAt;
        $this->place = $place;
    }

    public static function fromRecord(ChargingStationRecord $record, DateTimeImmutable $importedAt, Place $place): self
    {
        $station = new self($record->externalId, $importedAt, $place);
        $station->apply($record, $importedAt);

        return $station;
    }

    public function apply(ChargingStationRecord $record, DateTimeImmutable $importedAt): void
    {
        $this->operator = $record->operator;
        $this->street = $record->street;
        $this->postalCode = $record->postalCode;
        $this->city = $record->city;
        $this->latitude = $record->latitude;
        $this->longitude = $record->longitude;
        $this->totalPowerKw = $record->totalPowerKw;
        $this->chargePointCount = $record->chargePointCount;
        $this->connectorTypes = $record->connectorTypes;
        $this->type = $record->type;
        $this->commissionedAt = $record->commissionedAt;
        $this->importedAt = $importedAt;
    }
}
