<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Estimation\OrientationMapper;
use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;

/**
 * Streams the solar unit files of the MaStR export.
 */
final readonly class SolarScanner
{
    public function __construct(
        private OrientationMapper $orientations,
    ) {}

    public function scan(
        string $source,
        CatalogMapper $mapper,
        StatisticsCollector $collector,
        PointCollector $points,
    ): void {
        foreach (XmlElementStream::files($source, 'EinheitenSolar') as $file) {
            foreach (XmlElementStream::read($file, 'EinheitSolar') as $fields) {
                $collector->addSolar($fields, $mapper, $this->orientations);
                $points->addSolar($fields, $mapper);
            }
        }
    }
}
