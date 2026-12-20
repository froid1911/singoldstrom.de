<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceScope;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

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
        private ConsumptionCache $cache,
        private LoggerInterface $logger,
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
        $handle = $this->cache->lock('berlin-wfs');
        if (null === $handle) {
            return false;
        }
        try {
            $fresh = $this->client->fetch();
            $this->cache->write('berlin-wfs', $fresh);

            return true;
        } catch (Throwable $exception) {
            $this->logger->warning('Berlin consumption refresh failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        } finally {
            $this->cache->release($handle);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function load(): ?array
    {
        $ttl = $this->maxAgeDays * 86_400;
        $cached = $this->cache->readFresh('berlin-wfs', $ttl);
        if (null !== $cached) {
            return $cached;
        }
        $handle = $this->cache->lock('berlin-wfs');
        if (null === $handle) {
            return $this->cache->readStale('berlin-wfs');
        }
        try {
            $cached = $this->cache->readFresh('berlin-wfs', $ttl);
            if (null !== $cached) {
                return $cached;
            }
            try {
                $fresh = $this->client->fetch();
                $this->cache->write('berlin-wfs', $fresh);

                return $fresh;
            } catch (Throwable $exception) {
                $this->logger->warning('Berlin consumption refresh failed: {message}', [
                    'message' => $exception->getMessage(),
                ]);

                return $this->cache->readStale('berlin-wfs');
            }
        } finally {
            $this->cache->release($handle);
        }
    }
}
