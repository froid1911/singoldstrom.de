<?php

declare(strict_types=1);

namespace App\Mastr;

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
        private MunicipalityFilter $filter,
        private StorageExtractor $storageExtractor,
        private PvUnitRecordFactory $recordFactory,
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

                $record = $this->recordFactory->create($fields, $mapper);
                $result->pvUnits[] = $record;
                if (null !== $record->locationNumber) {
                    $locationToPv[$record->locationNumber] = $record->mastrNumber;
                }
            }
        }

        return $locationToPv;
    }
}
