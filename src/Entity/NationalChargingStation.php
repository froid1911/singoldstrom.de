<?php

declare(strict_types=1);

namespace App\Entity;

use App\Charging\ChargingStationRecord;
use App\Enum\ChargingType;
use App\Repository\NationalChargingStationRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One public charging station of the nationwide register import (all of Germany). Places without their own imported
 * stations (everything except the default place) query this table by distance.
 */
#[ORM\Entity(repositoryClass: NationalChargingStationRepository::class)]
#[ORM\Table(name: 'national_charging_station')]
#[ORM\UniqueConstraint(name: 'uniq_national_charging_station_external', columns: ['external_id'])]
#[ORM\Index(name: 'idx_national_charging_station_coords', columns: ['latitude', 'longitude'])]
class NationalChargingStation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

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

    public function __construct(ChargingStationRecord $record, DateTimeImmutable $importedAt)
    {
        $this->externalId = $record->externalId;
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
