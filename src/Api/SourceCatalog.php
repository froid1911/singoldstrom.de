<?php

declare(strict_types=1);

namespace App\Api;

use App\Consumption\PopulationFile;
use App\Source\SourceAttribution;
use App\Source\SourceCatalogMeta;
use App\Source\SourceDescriptor;
use App\Source\SourceRegistry;
use LogicException;

/**
 * Single backend catalog of public sources, publishers, URLs and licences used by /api/meta and /ueber.
 */
final readonly class SourceCatalog
{
    public function __construct(
        private PopulationFile $population,
        private SourceRegistry $sources,
    ) {}

    /**
     * @return list<array{
     *     key: string,
     *     name: string,
     *     publisher: string,
     *     url: string,
     *     license: string,
     *     importKey?: string,
     *     inFooter?: false,
     *     modified?: true,
     *     dataStatusLabel?: string,
     *     dataStatusFormat?: 'date'|'datetime'
     * }>
     */
    public function globalSources(): array
    {
        return array_map(
            static fn(SourceDescriptor $source): array => $source->catalogEntry(),
            $this->sources->catalogSources(),
        );
    }

    /**
     * @return array{
     *     key: string,
     *     name: string,
     *     publisher: string,
     *     url: string,
     *     license: string,
     *     importKey?: string,
     *     inFooter?: false,
     *     modified?: true,
     *     dataStatusLabel?: string,
     *     dataStatusFormat?: 'date'|'datetime'
     * }
     */
    public function loadProfiles(): array
    {
        $source = $this->sources->find('load-profiles');
        if (null === $source) {
            throw new LogicException('Load profile source descriptor is missing.');
        }

        return $source->catalogEntry();
    }

    /**
     * @return array{
     *     key: string,
     *     name: string,
     *     publisher: string,
     *     url: string,
     *     license: string,
     *     importKey?: string,
     *     inFooter?: false,
     *     modified?: true,
     *     dataStatusLabel?: string,
     *     dataStatusFormat?: 'date'|'datetime'
     * }|null
     */
    public function population(): ?array
    {
        $source = $this->population->source();
        if (null === $source) {
            return null;
        }

        return new SourceDescriptor(
            key: 'population',
            attribution: new SourceAttribution(
                name: $source['name'],
                publisher: $source['publisher'],
                url: $source['url'],
                license: $source['license'],
            ),
            showInCatalog: false,
            catalog: new SourceCatalogMeta(inFooter: false),
        )->catalogEntry();
    }
}
