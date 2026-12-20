<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real consumption for Berlin: districts, postal codes and the whole city from the Berlin Umweltatlas WFS.
 * The WFS is fetched once and cached for app.consumption.berlin.max_age_days; on failure stale cache is reused.
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class BerlinConsumptionProvider implements RefreshableConsumptionSource
{
    private const string SOURCE_KEY = 'berlin-open-data';
    private const string SOURCE_NAME = 'Energieverbrauch – Strom (Umweltatlas Berlin)';
    private const string PUBLISHER = 'Senatsverwaltung für Wirtschaft, Energie und Betriebe Berlin / GDI Berlin';
    private const string SOURCE_URL = 'https://daten.berlin.de/datensaetze/energieverbrauch-strom-wfs-238921d9';
    private const string LICENSE = 'Datenlizenz Deutschland – Zero – Version 2.0';

    private PlaceScope $scope;

    public function __construct(
        private BerlinWfsClient $client,
        private ConsumptionCacheLoader $cache,
        #[Autowire('%app.consumption.berlin.max_age_days%')]
        private int $maxAgeDays,
        #[Autowire('%app.consumption.scopes.berlin%')]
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
            priority: 60,
            cachePrefix: 'berlin-wfs',
            maxAgeDays: $this->maxAgeDays,
            scope: $this->scope,
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        $cached = $this->load();
        if (null === $cached) {
            return null;
        }
        $rows = BerlinConsumptionLookup::find($place, $cached);
        if (null === $rows) {
            return null;
        }

        return new ConsumptionData(
            householdsMwh: $rows['householdsMwh'],
            commercialMwh: $rows['commercialMwh'],
            municipalMwh: $rows['municipalMwh'],
            dataYear: $rows['dataYear'],
            sourceKey: self::SOURCE_KEY,
            sourceName: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            sourceUrl: self::SOURCE_URL,
            license: self::LICENSE,
            quality: ConsumptionData::QUALITY_OFFICIAL,
            method: 'Umweltatlas Berlin, Stromverbrauch ohne Eigenverbrauch und Netzverluste; Detailsektoren auf das neueste Gesamtjahr normiert.',
            unreportedSectors: ['municipal'],
        );
    }

    /** Fetches the WFS once, bypassing the TTL; used by the warmup command/cron. */
    #[Override]
    public function refresh(): bool
    {
        return $this->cache->refresh('berlin-wfs', fn(): array => $this->client->fetch(), 'Berlin');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function load(): ?array
    {
        return $this->cache->remember('berlin-wfs', $this->maxAgeDays, fn(): array => $this->client->fetch(), 'Berlin');
    }
}
