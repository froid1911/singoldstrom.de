<?php

declare(strict_types=1);

namespace App\Mastr;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Maps the fields of one EinheitSolar element to a PvUnitRecord. Coordinates are only kept for
 * larger units; operator, unit name and address details are never copied.
 */
final readonly class PvUnitRecordFactory
{
    public function __construct(
        private DistrictResolver $districtResolver,
        #[Autowire('%app.mastr.min_kwp_for_coordinates%')]
        private float $minKwpForCoordinates,
    ) {}

    /**
     * @param array<string, string> $fields
     */
    public function create(array $fields, CatalogMapper $mapper): PvUnitRecord
    {
        $grossKwp = XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0;
        $withCoordinates = $grossKwp >= $this->minKwpForCoordinates;

        return new PvUnitRecord(
            mastrNumber: $fields['EinheitMastrNummer'] ?? '',
            grossKwp: $grossKwp,
            netKw: XmlElementStream::float($fields, 'Nettonennleistung') ?? 0.0,
            commissionedAt: XmlElementStream::date($fields['Inbetriebnahmedatum'] ?? null),
            decommissionedAt: XmlElementStream::date($fields['DatumEndgueltigeStilllegung'] ?? null),
            status: $mapper->status($fields['EinheitBetriebsstatus'] ?? null),
            location: $mapper->location($fields['ArtDerSolaranlage'] ?? $fields['Lage'] ?? null),
            orientation: $mapper->orientation($fields['Hauptausrichtung'] ?? null),
            tilt: $mapper->tilt($fields['HauptausrichtungNeigungswinkel'] ?? null),
            usage: $mapper->usage($fields['Nutzungsbereich'] ?? null),
            postalCode: $fields['Postleitzahl'] ?? '',
            city: $fields['Ort'] ?? '',
            district: $this->districtResolver->resolve($fields['Ort'] ?? null),
            municipalityKey: $fields['Gemeindeschluessel'] ?? '',
            latitude: $withCoordinates ? XmlElementStream::float($fields, 'Breitengrad') : null,
            longitude: $withCoordinates ? XmlElementStream::float($fields, 'Laengengrad') : null,
            locationNumber: $fields['LokationMaStRNummer'] ?? null,
        );
    }
}
