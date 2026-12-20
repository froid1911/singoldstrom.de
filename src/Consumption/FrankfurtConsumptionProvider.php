<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real city-level electricity consumption for Frankfurt am Main from the city's Open Data portal.
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class FrankfurtConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'frankfurt-open-data';
    private const string SOURCE_NAME = 'Stromverbrauch Frankfurt am Main';
    private const string PUBLISHER = 'Stadt Frankfurt am Main, Bürgeramt Statistik und Wahlen (Mainova AG; Süwag Energie AG)';
    private const string SOURCE_URL = 'https://offenedaten.frankfurt.de/dcat/dataset/de-he-frankfurtam-stromverbrauch.html';
    private const string LICENSE = 'Datenlizenz Deutschland – Namensnennung – Version 2.0';

    private PlaceScope $scope;

    public function __construct(
        private FrankfurtConsumptionClient $client,
        private ConsumptionRowCache $cache,
        #[Autowire('%app.consumption.frankfurt.max_age_days%')]
        private int $maxAgeDays,
        #[Autowire('%app.consumption.scopes.frankfurt%')]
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
            cachePrefix: 'frankfurt',
            maxAgeDays: $this->maxAgeDays,
            scope: $this->scope,
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        $row = $this->load();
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
            method: 'Open Data Frankfurt, Stromverbrauch (Haushalte, Gewerbe, insgesamt) in MWh; kommunale Verbräuche nicht separat ausgewiesen.',
            unreportedSectors: ['municipal'],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function load(): ?array
    {
        return $this->cache->load('frankfurt', $this->maxAgeDays, fn(): ?array => $this->client->fetch(), 'Frankfurt');
    }
}
