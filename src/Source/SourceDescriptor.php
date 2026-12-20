<?php

declare(strict_types=1);

namespace App\Source;

/**
 * Single source of truth for one data source: public attribution, catalog visibility, import wiring and status
 * presentation. Consumers use the resolved helpers so a source can keep a stable key and expose aliases where needed.
 */
final readonly class SourceDescriptor
{
    public function __construct(
        public string $key,
        public SourceAttribution $attribution,
        public int $priority = 0,
        public bool $showInCatalog = true,
        public ?string $catalogKeyOverride = null,
        public ?string $statusKeyOverride = null,
        public ?string $statusLabelOverride = null,
        public ?string $importType = null,
        public ?SourceStatusKind $statusKind = null,
        public ?SourceImportPolicy $importPolicy = null,
        public bool $metaImport = false,
        public bool $metaImportPlace = false,
        public bool $metaImportPlaceFallback = false,
        public SourceCatalogMeta $catalog = new SourceCatalogMeta(),
        public SourceCapabilities $capabilities = new SourceCapabilities(),
        public ?SourceHealthPolicy $healthPolicy = null,
    ) {}

    public function catalogKey(): string
    {
        return $this->catalogKeyOverride ?? $this->key;
    }

    /**
     * True when the nationwide import run decides this source's status even for places with runs of their own.
     */
    public function nationwideFirst(): bool
    {
        return true === $this->importPolicy?->nationwideFirst;
    }

    public function statusKey(): string
    {
        return $this->statusKeyOverride ?? $this->key;
    }

    public function statusLabel(): string
    {
        return $this->statusLabelOverride ?? $this->attribution->name;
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
    public function catalogEntry(): array
    {
        $entry = [
            'key' => $this->catalogKey(),
            'name' => $this->attribution->name,
            'publisher' => $this->attribution->publisher,
            'url' => $this->attribution->url,
            'license' => $this->attribution->license,
        ];
        if (null !== $this->catalog->importKey) {
            $entry['importKey'] = $this->catalog->importKey;
        }
        if (!$this->catalog->inFooter) {
            $entry['inFooter'] = false;
        }
        if ($this->catalog->modified) {
            $entry['modified'] = true;
        }
        if (null !== $this->catalog->dataStatusLabel) {
            $entry['dataStatusLabel'] = $this->catalog->dataStatusLabel;
        }
        if (null !== $this->catalog->dataStatusFormat) {
            $entry['dataStatusFormat'] = $this->catalog->dataStatusFormat->value;
        }

        return $entry;
    }
}
