<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real city-wide electricity consumption for Stuttgart from Open Data Stuttgart (EnBW delivery to end consumers).
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class StuttgartConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'stuttgart-open-data';
    private const string SOURCE_NAME = 'Energie- und Wasserverbrauch Stuttgart (Stromverbrauch)';
    private const string PUBLISHER = 'Landeshauptstadt Stuttgart / EnBW Energie Baden-Württemberg AG';
    private const string SOURCE_URL = 'https://opendata.stuttgart.de/dataset/energie-und-wasserverbrauch';
    private const string LICENSE = 'CC BY 4.0';

    private PlaceScope $scope;

    public function __construct(
        private StuttgartConsumptionClient $client,
        private ConsumptionRowCache $cache,
        private ConsumptionSectorSplit $sectors,
        #[Autowire('%app.consumption.stuttgart.max_age_days%')]
        private int $maxAgeDays,
        #[Autowire('%app.consumption.scopes.stuttgart%')]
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
            cachePrefix: 'stuttgart',
            maxAgeDays: $this->maxAgeDays,
            scope: $this->scope,
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        $row = $this->cache->load('stuttgart', $this->maxAgeDays, fn(): ?array => $this->client->fetch(), 'Stuttgart');
        if (null === $row || !is_numeric($row['annualMwh'] ?? null)) {
            return null;
        }
        $total = (float) $row['annualMwh'];
        if ($total <= 0) {
            return null;
        }
        $split = $this->sectors->split($total);

        return new ConsumptionData(
            householdsMwh: $split['householdsMwh'],
            commercialMwh: $split['commercialMwh'],
            municipalMwh: $split['municipalMwh'],
            dataYear: is_numeric($row['year'] ?? null) ? (int) $row['year'] : null,
            sourceKey: self::SOURCE_KEY,
            sourceName: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            sourceUrl: self::SOURCE_URL,
            license: self::LICENSE,
            quality: ConsumptionData::QUALITY_OFFICIAL,
            method: 'Open Data Stuttgart, Stromabgabe an Endverbraucher in Stuttgart (ohne Leitungsverluste/Eigenverbrauch), '
            . 'GWh → MWh; nur Gesamtstadt veröffentlicht, Sektoraufteilung für das Lastprofil mit Projektstandard '
            . $this->sectors->label()
            . ' Haushalte/Gewerbe/Kommune geschätzt.',
            estimatedSectors: ['households', 'commercial', 'municipal'],
        );
    }
}
