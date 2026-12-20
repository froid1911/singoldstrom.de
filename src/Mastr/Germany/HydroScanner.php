<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;

/**
 * Streams the hydropower unit files of the MaStR export.
 */
final readonly class HydroScanner
{
    public function scan(
        string $source,
        CatalogMapper $mapper,
        StatisticsCollector $collector,
        PointCollector $points,
    ): void {
        foreach (XmlElementStream::files($source, 'EinheitenWasser') as $file) {
            foreach (XmlElementStream::read($file, 'EinheitWasser') as $fields) {
                $collector->addHydro($fields, $mapper);
                $points->addHydro($fields, $mapper);
            }
        }
    }
}
