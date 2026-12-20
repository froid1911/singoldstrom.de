<?php

declare(strict_types=1);

namespace App\Charging;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Keeps the charging stations within the configured radius around the town centre.
 */
final readonly class ChargingExtractor
{
    public function __construct(
        private ChargingRegisterParser $parser,
        #[Autowire('%app.charging.radius_km%')]
        public float $radiusKm,
    ) {}

    /**
     * All stations of the register (nationwide import), no radius filter.
     *
     * @return array{stations: list<ChargingStationRecord>, scanned: int}
     */
    public function extractAll(string $file): array
    {
        /** @var array<string, ChargingStationRecord> $stations the register has duplicate rows for some stations */
        $stations = [];
        $scanned = 0;
        foreach ($this->parser->parse($file) as $record) {
            $scanned++;
            $stations[$record->externalId] = $record;
        }

        return ['stations' => array_values($stations), 'scanned' => $scanned];
    }

    /**
     * @return array{stations: list<ChargingStationRecord>, scanned: int}
     */
    public function extract(string $file, float $latitude, float $longitude): array
    {
        $stations = [];
        $scanned = 0;
        foreach ($this->parser->parse($file) as $record) {
            $scanned++;
            if (GeoDistance::km($latitude, $longitude, $record->latitude, $record->longitude) <= $this->radiusKm) {
                $stations[] = $record;
            }
        }

        return ['stations' => $stations, 'scanned' => $scanned];
    }
}
