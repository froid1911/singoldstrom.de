<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WindHourRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Hourly wind speed (100 m above ground) from the Open-Meteo forecast for the local wind estimate.
 * Written via DBAL by WindHourRepository::upsert().
 */
#[ORM\Entity(repositoryClass: WindHourRepository::class)]
#[ORM\Table(name: 'wind_hour')]
#[ORM\UniqueConstraint(name: 'uniq_wind_hour_place_hour', columns: ['place_id', 'hour'])]
class WindHour
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Place::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public private(set) Place $place;

    /** Start of the hour, UTC */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $hour;

    #[ORM\Column(name: 'speed_ms', type: Types::FLOAT)]
    public private(set) float $speedMs = 0.0;

    #[ORM\Column(length: 8)]
    public private(set) string $source = 'forecast';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $updatedAt;

    public function __construct(Place $place, DateTimeImmutable $hour, DateTimeImmutable $updatedAt)
    {
        $this->place = $place;
        $this->hour = $hour;
        $this->updatedAt = $updatedAt;
    }
}
