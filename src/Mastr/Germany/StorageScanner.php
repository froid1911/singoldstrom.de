<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;

/**
 * Streams the storage unit files and their plant capacities of the MaStR export.
 */
final readonly class StorageScanner
{
    public function scan(
        string $source,
        CatalogMapper $mapper,
        StatisticsCollector $collector,
        PointCollector $points,
    ): void {
        $capacities = $this->capacities($source);
        foreach (XmlElementStream::files($source, 'EinheitenStromSpeicher') as $file) {
            foreach (XmlElementStream::read($file, 'EinheitStromSpeicher') as $fields) {
                $capacity = $capacities[$fields['SpeMastrNummer'] ?? ''] ?? 0.0;
                $collector->addStorage($fields, $mapper, $capacity);
                $points->addStorage($fields, $mapper, $capacity);
            }
        }
    }

    /**
     * @return array<string, float> plant number => usable capacity in kWh
     */
    private function capacities(string $source): array
    {
        $capacities = [];
        foreach (XmlElementStream::files($source, 'AnlagenStromSpeicher') as $file) {
            foreach (XmlElementStream::read($file, 'AnlageStromSpeicher') as $fields) {
                $number = $fields['MaStRNummer'] ?? '';
                $capacity = XmlElementStream::float($fields, 'NutzbareSpeicherkapazitaet');
                if ('' !== $number && null !== $capacity) {
                    $capacities[$number] = $capacity;
                }
            }
        }

        return $capacities;
    }
}
