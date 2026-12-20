<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Annual electricity consumption of a place together with its provenance. Consumers use the sector split to build
 * the hourly load profile; `quality` and the source fields drive the visible source label.
 */
final readonly class ConsumptionData
{
    public const string QUALITY_LOCAL = 'local';
    public const string QUALITY_CONFIGURED = 'configured';
    public const string QUALITY_OFFICIAL = 'official';
    public const string QUALITY_REPORTED = 'reported';
    public const string QUALITY_MODELLED = 'modelled';
    public const string QUALITY_ESTIMATED = 'estimated';

    public function __construct(
        public float $householdsMwh,
        public float $commercialMwh,
        public float $municipalMwh,
        public ?int $dataYear,
        public string $sourceKey,
        public string $sourceName,
        public string $publisher,
        public ?string $sourceUrl,
        public string $license,
        public string $quality,
        public ?float $reportRenewableShare = null,
        public ?float $commercialBandShare = null,
        public ?int $population = null,
        public ?string $method = null,
        public ?string $state = null,
        /** @var list<string> */
        public array $unreportedSectors = [],
        /** @var list<string> */
        public array $estimatedSectors = [],
        public bool $assumptionDay = false,
        public ?string $fetchedAt = null,
    ) {}

    public function annualMwh(): float
    {
        return $this->householdsMwh + $this->commercialMwh + $this->municipalMwh;
    }

    public function withContext(?string $state, bool $assumptionDay, ?string $fetchedAt): self
    {
        return new self(
            householdsMwh: $this->householdsMwh,
            commercialMwh: $this->commercialMwh,
            municipalMwh: $this->municipalMwh,
            dataYear: $this->dataYear,
            sourceKey: $this->sourceKey,
            sourceName: $this->sourceName,
            publisher: $this->publisher,
            sourceUrl: $this->sourceUrl,
            license: $this->license,
            quality: $this->quality,
            reportRenewableShare: $this->reportRenewableShare,
            commercialBandShare: $this->commercialBandShare,
            population: $this->population,
            method: $this->method,
            state: $state,
            unreportedSectors: $this->unreportedSectors,
            estimatedSectors: $this->estimatedSectors,
            assumptionDay: $assumptionDay,
            fetchedAt: $fetchedAt,
        );
    }

    public function qualityLabel(): string
    {
        return match ($this->quality) {
            self::QUALITY_LOCAL => 'Lokale Angabe',
            self::QUALITY_CONFIGURED => 'Konfigurierter Wert',
            self::QUALITY_OFFICIAL => 'Amtliche Daten',
            self::QUALITY_REPORTED => 'Kommunale Bilanz',
            self::QUALITY_MODELLED => 'Modellwert',
            self::QUALITY_ESTIMATED => 'Schätzung',
            default => 'Unbekannte Quelle',
        };
    }

    /** Value of the scenario API field `consumptionSource` for this data record. */
    public function scenarioSource(): string
    {
        return match ($this->quality) {
            self::QUALITY_LOCAL => 'local',
            self::QUALITY_CONFIGURED => 'configured',
            default => $this->quality,
        };
    }
}
