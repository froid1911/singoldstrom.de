<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Enum\PlaceKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real city-state electricity consumption for Hamburg from the Statistikamt Nord energy balance.
 */
#[AutoconfigureTag('app.consumption.source', ['priority' => 55])]
final readonly class HamburgConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'hamburg-energy-balance';
    private const string SOURCE_NAME = 'Energiebilanz Hamburg (Endenergieverbrauch Strom)';
    private const string PUBLISHER = 'Statistisches Amt für Hamburg und Schleswig-Holstein';
    private const string SOURCE_URL = 'https://www.statistik-nord.de/fileadmin/Dokumente/EB_CO2_HH_2024.xlsx';
    private const string LICENSE = 'Quellenangabe: Statistisches Amt für Hamburg und Schleswig-Holstein';

    public function __construct(
        private HamburgEnergyBalanceClient $client,
        private ConsumptionRowCache $cache,
        #[Autowire('%app.consumption.hamburg.max_age_days%')]
        private int $maxAgeDays,
    ) {}

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        if (!in_array($place->kind, [PlaceKind::City, PlaceKind::State], true) || 'Hamburg' !== $place->name) {
            return null;
        }
        if (null !== $place->state && 'Hamburg' !== $place->state) {
            return null;
        }
        $row = $this->cache->load('hamburg', $this->maxAgeDays, fn(): ?array => $this->client->fetch(), 'Hamburg');
        if (null === $row) {
            return null;
        }

        return new ConsumptionData(
            householdsMwh: (float) ($row['householdsMwh'] ?? 0.0),
            commercialMwh: (float) ($row['commercialMwh'] ?? 0.0),
            municipalMwh: 0.0,
            dataYear: is_numeric($row['year'] ?? null) ? (int) $row['year'] : null,
            sourceKey: self::SOURCE_KEY,
            sourceName: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            sourceUrl: self::SOURCE_URL,
            license: self::LICENSE,
            quality: ConsumptionData::QUALITY_OFFICIAL,
            method: 'Energiebilanz Hamburg, Endenergieverbrauch Strom in Mio. kWh → MWh; Haushalte separat, '
            . 'Gewerbe/Industrie/Verkehr als Rest; kommunale Verbräuche nicht separat ausgewiesen.',
            unreportedSectors: ['municipal'],
        );
    }
}
