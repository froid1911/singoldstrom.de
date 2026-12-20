<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Mastr\CatalogMapper;
use App\Mastr\MastrExtractor;
use App\Mastr\OperatorDirectory;
use App\Plants\PlantVisibility;
use DateTimeImmutable;

/**
 * Streams the nationwide MaStR export once and aggregates all units per postal code. The result is small enough to
 * ship to production weekly and lets the app show data for any German postal code without a per-place import.
 */
final readonly class GermanyAggregator
{
    public function __construct(
        private MastrExtractor $extractor,
        private CatalogMapper $catalogMapper,
        private SolarScanner $solar,
        private StorageScanner $storage,
        private HydroScanner $hydro,
        private OperatorDirectory $operators,
        private PlantVisibility $visibility,
    ) {}

    /**
     * @return array{meta: array<string, mixed>, places: array<string, array<string, mixed>>}
     */
    public function aggregate(string $source, DateTimeImmutable $generatedAt): array
    {
        $catalog = $this->extractor->loadCatalog($source);
        $mapper = $this->catalogMapper->withCatalog($catalog);
        $collector = new StatisticsCollector();
        $points = new PointCollector();
        $this->solar->scan($source, $mapper, $collector, $points);
        $this->storage->scan($source, $mapper, $collector, $points);
        $this->hydro->scan($source, $mapper, $collector, $points);
        $operators = $this->operators->lookup($source, $catalog, $points->operatorNumbers());
        $pointsByPlz = new PointFinalizer($this->visibility)->settle($points->candidates(), $operators);

        return [
            'meta' => [
                'generatedAt' => $generatedAt->format(DATE_ATOM),
                'source' => basename($source),
                ...$collector->stats($pointsByPlz),
            ],
            'places' => $collector->toArray($pointsByPlz),
        ];
    }
}
