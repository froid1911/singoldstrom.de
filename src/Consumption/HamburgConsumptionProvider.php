<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real city-state electricity consumption for Hamburg from the Statistikamt Nord energy balance.
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class HamburgConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'hamburg-energy-balance';
    private const string SOURCE_NAME = 'Energiebilanz Hamburg (Endenergieverbrauch Strom)';
    private const string PUBLISHER = 'Statistisches Amt für Hamburg und Schleswig-Holstein';
    private const string SOURCE_URL = 'https://www.statistik-nord.de/fileadmin/Dokumente/EB_CO2_HH_2024.xlsx';
    private const string LICENSE = 'Quellenangabe: Statistisches Amt für Hamburg und Schleswig-Holstein';

    private PlaceScope $scope;

    public function __construct(
        private HamburgEnergyBalanceClient $client,
        private ConsumptionRowCache $cache,
        #[Autowire('%app.consumption.hamburg.max_age_days%')]
        private int $maxAgeDays,
        #[Autowire('%app.consumption.scopes.hamburg%')]
        array $scope,
    ) {
        $this->scope = new PlaceScope($scope);
    }

    #[Override]
    public function descriptor(): ConsumptionSourceDescriptor
    {
        return new ConsumptionSourceDescriptor(
            key: self::SOURCE_KEY,
            name: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            url: self::SOURCE_URL,
            license: self::LICENSE,
            priority: 55,
            cachePrefix: 'hamburg',
            maxAgeDays: $this->maxAgeDays,
            scope: $this->scope,
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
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
