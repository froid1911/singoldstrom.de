<?php

declare(strict_types=1);

namespace App\Mastr;

/**
 * Battery storage units of the municipality plus their usable capacity, which lives in a
 * separate file (AnlagenStromSpeicher) linked via the SpeMastrNummer.
 */
final readonly class StorageExtractor
{
    public function __construct(
        private DistrictResolver $districtResolver,
        private MunicipalityFilter $filter,
    ) {}

    /**
     * @param array<string, string> $locationToPv
     */
    public function extract(string $directory, CatalogMapper $mapper, ExtractResult $result, array $locationToPv): void
    {
        /** @var array<string, array<string, string>> $units */
        $units = [];
        foreach (XmlElementStream::files($directory, 'EinheitenStromSpeicher') as $file) {
            foreach (XmlElementStream::read($file, 'EinheitStromSpeicher', $this->filter->mightMatch(...)) as $fields) {
                $result->increment('storageScanned');
                if (array_key_exists('EinheitMastrNummer', $fields) && $this->filter->matches($fields)) {
                    $units[$fields['EinheitMastrNummer']] = $fields;
                }
            }
        }

        $capacities = $this->storageCapacities(
            $directory,
            array_filter(array_map(static fn(array $fields): ?string => $fields['SpeMastrNummer'] ?? null, $units)),
        );

        foreach ($units as $number => $fields) {
            $capacity = $capacities[$fields['SpeMastrNummer'] ?? ''] ?? null;
            if (null === $capacity) {
                $result->increment('storageWithoutCapacity');
            }
            $location = $fields['LokationMaStRNummer'] ?? '';

            $result->storageUnits[] = new StorageUnitRecord(
                mastrNumber: $number,
                usableKwh: $capacity ?? 0.0,
                powerKw: XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0,
                commissionedAt: XmlElementStream::date($fields['Inbetriebnahmedatum'] ?? null),
                decommissionedAt: XmlElementStream::date($fields['DatumEndgueltigeStilllegung'] ?? null),
                status: $mapper->status($fields['EinheitBetriebsstatus'] ?? null),
                postalCode: $fields['Postleitzahl'] ?? '',
                city: $fields['Ort'] ?? '',
                district: $this->districtResolver->resolve($fields['Ort'] ?? null),
                linkedPvUnitNumber: $locationToPv[$location] ?? null,
            );
            $result->increment('storageMatched');
        }
    }

    /**
     * @param array<string, string> $plantNumbers unit number => plant number
     *
     * @return array<string, float> plant number => usable capacity in kWh
     */
    private function storageCapacities(string $directory, array $plantNumbers): array
    {
        if ([] === $plantNumbers) {
            return [];
        }

        $wanted = array_flip($plantNumbers);
        $prefilter = static function (string $xml) use ($wanted): bool {
            $match = [];

            return (
                1 === preg_match('/<MaStRNummer>([^<]+)<\/MaStRNummer>/', $xml, $match)
                && array_key_exists($match[1], $wanted)
            );
        };

        $capacities = [];
        foreach (XmlElementStream::files($directory, 'AnlagenStromSpeicher') as $file) {
            foreach (XmlElementStream::read($file, 'AnlageStromSpeicher', $prefilter) as $fields) {
                $capacity = XmlElementStream::float($fields, 'NutzbareSpeicherkapazitaet');
                if (array_key_exists('MaStRNummer', $fields) && null !== $capacity) {
                    $capacities[$fields['MaStRNummer']] = $capacity;
                }
            }
        }

        return $capacities;
    }
}
