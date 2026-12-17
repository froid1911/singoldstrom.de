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
        #[Autowire('%app.city.latitude%')]
        private float $latitude,
        #[Autowire('%app.city.longitude%')]
        private float $longitude,
        #[Autowire('%app.charging.radius_km%')]
        public float $radiusKm,
    ) {}

    /**
     * @return array{stations: list<ChargingStationRecord>, scanned: int}
     */
    public function extract(string $file): array
    {
        $stations = [];
        $scanned = 0;
        foreach ($this->parser->parse($file) as $record) {
            $scanned++;
            if (
                GeoDistance::km($this->latitude, $this->longitude, $record->latitude, $record->longitude)
                <= $this->radiusKm
            ) {
                $stations[] = $record;
            }
        }

        return ['stations' => $stations, 'scanned' => $scanned];
    }
}
