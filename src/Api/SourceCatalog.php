<?php

declare(strict_types=1);

namespace App\Api;

use App\Consumption\PopulationFile;

/**
 * Single backend catalog of public sources, publishers, URLs and licences used by /api/meta and /ueber.
 */
final readonly class SourceCatalog
{
    public function __construct(
        private PopulationFile $population,
    ) {}

    /**
     * @return list<array{key: string, name: string, publisher: string, url: string, license: string}>
     */
    public function globalSources(): array
    {
        return [
            [
                'key' => 'mastr',
                'name' => 'Marktstammdatenregister',
                'publisher' => 'Bundesnetzagentur',
                'url' => 'https://www.marktstammdatenregister.de',
                'license' => 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
            ],
            [
                'key' => 'charging',
                'name' => 'Ladesäulenregister',
                'publisher' => 'Bundesnetzagentur',
                'url' => 'https://www.bundesnetzagentur.de/ladesaeulenregister',
                'license' => 'CC BY 4.0',
            ],
            [
                'key' => 'open-meteo',
                'name' => 'Open-Meteo',
                'publisher' => 'Open-Meteo.com',
                'url' => 'https://open-meteo.com',
                'license' => 'CC BY 4.0',
            ],
            [
                'key' => 'satellite',
                'name' => 'Satellitendaten EUMETSAT LSA SAF',
                'publisher' => 'EUMETSAT, über Open-Meteo.com',
                'url' => 'https://lsa-saf.eumetsat.int',
                'license' => 'CC BY 4.0 (Open-Meteo)',
            ],
            [
                'key' => 'energy-charts',
                'name' => 'Börsenstrompreise und Erneuerbaren-Anteil',
                'publisher' => 'Bundesnetzagentur | SMARD.de und Fraunhofer ISE, über Energy-Charts',
                'url' => 'https://www.energy-charts.info',
                'license' => 'CC BY 4.0',
            ],
            [
                'key' => 'kba',
                'name' => 'Pkw mit Elektroantrieb (Gemeinden)',
                'publisher' => 'Kraftfahrt-Bundesamt',
                'url' => 'https://www.kba.de',
                'license' => 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
            ],
            [
                'key' => 'geonames',
                'name' => 'GeoNames – Postleitzahlen Deutschland',
                'publisher' => 'GeoNames',
                'url' => 'https://www.geonames.org/',
                'license' => 'CC BY 4.0',
            ],
            [
                'key' => 'berlin-open-data',
                'name' => 'Berlin Open Data – Postleitzahlen und Bezirksgrenzen',
                'publisher' => 'Amt für Statistik Berlin-Brandenburg / GDI Berlin',
                'url' => 'https://daten.berlin.de',
                'license' => 'CC BY 3.0 DE',
            ],
        ];
    }

    /**
     * @return array{key: string, name: string, publisher: string, url: string, license: string}
     */
    public function loadProfiles(): array
    {
        return [
            'key' => 'load-profiles',
            'name' => 'Standardlastprofile Strom 2025 (H25, G25)',
            'publisher' => 'BDEW',
            'url' => 'https://www.bdew.de/energie/standardlastprofile-strom/',
            'license' => 'Nutzung freigegeben',
        ];
    }

    /**
     * @return array{key: string, name: string, publisher: string, url: string, license: string}|null
     */
    public function population(): ?array
    {
        $source = $this->population->source();
        if (null === $source) {
            return null;
        }

        return [
            'key' => 'population',
            'name' => $source['name'],
            'publisher' => $source['publisher'],
            'url' => $source['url'],
            'license' => $source['license'],
        ];
    }
}
