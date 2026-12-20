<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Enum\PlaceKind;
use App\Place\PlaceKey;
use App\Place\PlaceMunicipalityResolver;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real (or explicitly marked calculated) municipal electricity consumption from the Energieatlas
 * Rheinland-Pfalz for cities, districts, municipalities and the whole state. Rows are cached per region code.
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class RlpConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'rlp-energieatlas';
    private const string SOURCE_NAME = 'Stromverbrauch im Energieatlas Rheinland-Pfalz';
    private const string PUBLISHER = 'Energie- und Klimaschutzagentur Rheinland-Pfalz / Energieatlas Rheinland-Pfalz';
    private const string SOURCE_URL = 'https://www.energieatlas.rlp.de/earp/daten/strom/stromverbrauch';
    private const string LICENSE = 'Quellenangabe: Energie- und Klimaschutzagentur Rheinland-Pfalz/Energieatlas';

    private PlaceScope $scope;

    public function __construct(
        private RlpDataset $dataset,
        private PlaceMunicipalityResolver $municipalities,
        #[Autowire('%app.consumption.scopes.rlp%')]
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
            priority: 45,
            cachePrefix: 'rlp-',
            maxAgeDays: $this->dataset->maxAgeDays(),
            scope: $this->scope,
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        $code = $this->regionCode($place);
        if (null === $code) {
            return null;
        }
        $row = $this->dataset->row($code);
        if (null === $row) {
            return null;
        }
        $status = is_string($row['status'] ?? null) ? $row['status'] : '';
        $quality = str_contains(mb_strtolower($status), 'real') && !str_contains(mb_strtolower($status), 'berechnet')
            ? ConsumptionData::QUALITY_OFFICIAL
            : ConsumptionData::QUALITY_MODELLED;

        return new ConsumptionData(
            householdsMwh: (float) ($row['householdsMwh'] ?? 0.0),
            commercialMwh: (float) ($row['commercialMwh'] ?? 0.0),
            municipalMwh: (float) ($row['municipalMwh'] ?? 0.0),
            dataYear: is_numeric($row['year'] ?? null) ? (int) $row['year'] : null,
            sourceKey: self::SOURCE_KEY,
            sourceName: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            sourceUrl: self::SOURCE_URL,
            license: self::LICENSE,
            quality: $quality,
            method: sprintf(
                'Energieatlas RLP, Stromverbrauch nach Sektoren (%s); Haushalte, Gewerbe/Handel/Dienstleistungen + Wirtschaft, Kommunen.',
                '' === $status ? 'Datengrundlage unbekannt' : $status,
            ),
        );
    }

    private function regionCode(Place $place): ?string
    {
        $key = PlaceKey::fromPlace($place);
        if (PlaceKind::Kreis === $place->kind) {
            return 1 === preg_match('/^kreis-(\d{5})$/', $key->value, $matches) ? $matches[1] . '00000' : null;
        }
        if (PlaceKind::State === $place->kind || 'land-rheinland-pfalz' === $key->value) {
            return '0700000000';
        }
        $ags = $this->municipalities->resolve($place);
        if (null === $ags || 1 !== preg_match('/^\d{8}$/', $ags)) {
            return null;
        }

        return $ags . '00';
    }
}
