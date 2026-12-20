<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Enum\PlaceKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real city-wide electricity consumption for Stuttgart from Open Data Stuttgart (EnBW delivery to end consumers).
 */
#[AutoconfigureTag('app.consumption.source', ['priority' => 55])]
final readonly class StuttgartConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'stuttgart-open-data';
    private const string SOURCE_NAME = 'Energie- und Wasserverbrauch Stuttgart (Stromverbrauch)';
    private const string PUBLISHER = 'Landeshauptstadt Stuttgart / EnBW Energie Baden-Württemberg AG';
    private const string SOURCE_URL = 'https://opendata.stuttgart.de/dataset/energie-und-wasserverbrauch';
    private const string LICENSE = 'CC BY 4.0';

    public function __construct(
        private StuttgartConsumptionClient $client,
        private ConsumptionRowCache $cache,
        private ConsumptionSectorSplit $sectors,
        #[Autowire('%app.consumption.stuttgart.max_age_days%')]
        private int $maxAgeDays,
    ) {}

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        if (PlaceKind::City !== $place->kind || 'Stuttgart' !== $place->name) {
            return null;
        }
        if (null !== $place->state && 'Baden-Württemberg' !== $place->state) {
            return null;
        }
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
