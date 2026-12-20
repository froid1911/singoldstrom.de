<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Enum\PlaceKind;
use App\Place\PlaceMunicipalityResolver;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Real municipal consumption from the UBA KomET dataset for municipalities and districts that participate in the
 * survey. The dataset is fetched lazily and cached in the consumption cache; municipalities not in KomET fall
 * through to the nationwide estimate.
 */
#[AutoconfigureTag('app.consumption.source', ['priority' => 40])]
final readonly class KometConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'uba-komet';
    private const string SOURCE_NAME = 'KomET – Kommunale Energie- und Treibhausgasdaten';
    private const string PUBLISHER = 'Umweltbundesamt';
    private const string SOURCE_URL = 'https://www.umweltbundesamt.de/themen/klima-energie/klimaschutz-energiepolitik-in-deutschland/kommunaler-klimaschutz/erhebung-der-kommunalen-energie-treibhausgasdaten';
    private const string LICENSE = 'Umweltbundesamt Data Cube (Nutzungsbedingungen siehe Datenquelle)';

    public function __construct(
        private KometDataset $dataset,
        private PlaceMunicipalityResolver $municipalities,
    ) {}

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        if ($place->isDefault) {
            return null;
        }
        $key = $this->regionKey($place);
        if (null === $key) {
            return null;
        }
        $rows = $this->dataset->rows();
        if (null === $rows) {
            return null;
        }
        $row = $rows[$key] ?? null;
        if (!is_array($row)) {
            return null;
        }
        $year = $row['year'] ?? null;

        return new ConsumptionData(
            householdsMwh: (float) ($row['householdsMwh'] ?? 0.0),
            commercialMwh: (float) ($row['commercialMwh'] ?? 0.0),
            municipalMwh: (float) ($row['municipalMwh'] ?? 0.0),
            dataYear: is_numeric($year) ? (int) $year : null,
            sourceKey: self::SOURCE_KEY,
            sourceName: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            sourceUrl: self::SOURCE_URL,
            license: self::LICENSE,
            quality: ConsumptionData::QUALITY_REPORTED,
            method: 'Freiwillige kommunale Energie- und THG-Bilanz (KomET), Strom + Heizstrom; Gewerbe/Industrie/Verkehr zusammengefasst.',
        );
    }

    public function refresh(): bool
    {
        return $this->dataset->refresh();
    }

    private function regionKey(Place $place): ?string
    {
        if (PlaceKind::Kreis === $place->kind) {
            return 1 === preg_match('/^kreis-(\d{5})$/', $place->plz, $matches) ? $matches[1] : null;
        }

        return $this->municipalities->resolve($place);
    }
}
