<?php

declare(strict_types=1);

namespace App\Mastr;

use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Streams the MaStR full export (ZIP or unpacked directory) and keeps solar and storage units of one municipality.
 *
 * Files used: Katalogwerte.xml, EinheitenSolar_*.xml, EinheitenStromSpeicher_*.xml, AnlagenStromSpeicher_*.xml.
 * Personal data (operator, unit names, streets) is never copied into the result.
 */
final readonly class MastrExtractor
{
    public function __construct(
        private CatalogMapper $catalogMapper,
        private DistrictResolver $districtResolver,
        private MunicipalityFilter $filter,
        private StorageExtractor $storageExtractor,
        #[Autowire('%app.mastr.min_kwp_for_coordinates%')]
        private float $minKwpForCoordinates,
    ) {}

    public function extract(string $directory): ExtractResult
    {
        $mapper = $this->catalogMapper->withCatalog($this->loadCatalog($directory));
        $result = new ExtractResult();

        $locationToPv = $this->extractSolar($directory, $mapper, $result);
        $this->storageExtractor->extract($directory, $mapper, $result, $locationToPv);

        return $result;
    }

    /**
     * @return array<string, string>
     */
    public function loadCatalog(string $directory): array
    {
        $catalog = [];
        foreach (XmlElementStream::files($directory, 'Katalogwerte') as $file) {
            foreach (XmlElementStream::read($file, 'Katalogwert') as $fields) {
                if (array_key_exists('Id', $fields) && array_key_exists('Wert', $fields)) {
                    $catalog[$fields['Id']] = $fields['Wert'];
                }
            }
        }

        return $catalog;
    }

    /**
     * @return array<string, string> Lokation number => PV unit number (to link storage units)
     */
    private function extractSolar(string $directory, CatalogMapper $mapper, ExtractResult $result): array
    {
        $locationToPv = [];
        foreach (XmlElementStream::files($directory, 'EinheitenSolar') as $file) {
            foreach (XmlElementStream::read($file, 'EinheitSolar', $this->filter->mightMatch(...)) as $fields) {
                $result->increment('solarScanned');
                $match = $this->filter->classify($fields);
                $result->increment(match ($match) {
                    MunicipalityFilter::BY_KEY => 'solarMatchedByKey',
                    MunicipalityFilter::BY_POSTAL_CODE => 'solarMatchedByPostalCodeOnly',
                    MunicipalityFilter::POSTAL_CODE_OTHER_KEY => 'solarPostalCodeWithOtherKey',
                    MunicipalityFilter::NONE => 'solarOther',
                });
                if (!$this->filter->matches($fields)) {
                    continue;
                }

                $record = $this->solarRecord($fields, $mapper);
                $result->pvUnits[] = $record;
                if (null !== $record->locationNumber) {
                    $locationToPv[$record->locationNumber] = $record->mastrNumber;
                }
            }
        }

        return $locationToPv;
    }

    /**
     * @param array<string, string> $fields
     */
    private function solarRecord(array $fields, CatalogMapper $mapper): PvUnitRecord
    {
        $grossKwp = XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0;
        $withCoordinates = $grossKwp >= $this->minKwpForCoordinates;

        return new PvUnitRecord(
            mastrNumber: $fields['EinheitMastrNummer'] ?? '',
            grossKwp: $grossKwp,
            netKw: XmlElementStream::float($fields, 'Nettonennleistung') ?? 0.0,
            commissionedAt: $this->date($fields['Inbetriebnahmedatum'] ?? null),
            decommissionedAt: $this->date($fields['DatumEndgueltigeStilllegung'] ?? null),
            status: $mapper->status($fields['EinheitBetriebsstatus'] ?? null),
            location: $mapper->location($fields['Lage'] ?? null),
            orientation: $mapper->orientation($fields['Hauptausrichtung'] ?? null),
            tilt: $mapper->tilt($fields['HauptausrichtungNeigungswinkel'] ?? null),
            postalCode: $fields['Postleitzahl'] ?? '',
            city: $fields['Ort'] ?? '',
            district: $this->districtResolver->resolve($fields['Ort'] ?? null),
            municipalityKey: $fields['Gemeindeschluessel'] ?? '',
            latitude: $withCoordinates ? XmlElementStream::float($fields, 'Breitengrad') : null,
            longitude: $withCoordinates ? XmlElementStream::float($fields, 'Laengengrad') : null,
            locationNumber: $fields['LokationMaStRNummer'] ?? null,
        );
    }

    private function date(?string $value): ?DateTimeImmutable
    {
        return XmlElementStream::date($value);
    }
}
