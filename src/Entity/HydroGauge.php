<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\HydroGaugeRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Automatically discovered river gauge: PEGELONLINE station or GloFAS model cell.
 * The configured HND gauges remain in app.hydro.gauges; this table stores the nationwide additions.
 */
#[ORM\Entity(repositoryClass: HydroGaugeRepository::class)]
#[ORM\Table(name: 'hydro_gauge')]
#[ORM\UniqueConstraint(name: 'uniq_hydro_gauge_key', columns: ['gauge_key'])]
class HydroGauge
{
    public const string SOURCE_HND = 'hnd';
    public const string SOURCE_PEGELONLINE = 'pegelonline';
    public const string SOURCE_GLOFAS = 'glofas';

    public const string RESOLUTION_QUARTER_HOUR = 'quarter-hour';
    public const string RESOLUTION_DAILY = 'daily';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 64)]
    public private(set) string $gaugeKey;

    #[ORM\Column(length: 16)]
    public private(set) string $source;

    #[ORM\Column(length: 64)]
    public private(set) string $externalId;

    #[ORM\Column(length: 120)]
    public private(set) string $name;

    #[ORM\Column(length: 120)]
    public private(set) string $river;

    #[ORM\Column(nullable: true)]
    public private(set) ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    public private(set) ?float $longitude = null;

    #[ORM\Column(name: 'design_flow_m3s', nullable: true)]
    public private(set) ?float $designFlowM3s = null;

    #[ORM\Column(length: 16)]
    public private(set) string $resolution = self::RESOLUTION_QUARTER_HOUR;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $updatedAt;

    public function __construct(
        string $gaugeKey,
        string $source,
        string $externalId,
        string $name,
        string $river,
        DateTimeImmutable $updatedAt,
    ) {
        $this->gaugeKey = $gaugeKey;
        $this->source = $source;
        $this->externalId = $externalId;
        $this->name = $name;
        $this->river = $river;
        $this->updatedAt = $updatedAt;
    }

    public function locate(?float $latitude, ?float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function calibrate(?float $designFlowM3s): void
    {
        $this->designFlowM3s = null === $designFlowM3s || $designFlowM3s <= 0.0 ? null : $designFlowM3s;
    }

    public function resolution(string $resolution): void
    {
        $this->resolution = $resolution;
    }

    public function touch(DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }
}
