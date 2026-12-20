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
        public string $name,
        public string $publisher,
        public string $url,
        public string $license,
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
        public ?string $metaImportKey = null,
        public SourceCapabilities $capabilities = new SourceCapabilities(),
        public ?SourceHealthPolicy $healthPolicy = null,
    ) {}

    public function catalogKey(): string
    {
        return $this->catalogKeyOverride ?? $this->key;
    }

    public function statusKey(): string
    {
        return $this->statusKeyOverride ?? $this->key;
    }

    public function statusLabel(): string
    {
        return $this->statusLabelOverride ?? $this->name;
    }

    /**
     * @return array{key: string, name: string, publisher: string, url: string, license: string, importKey?: string}
     */
    public function catalogEntry(): array
    {
        $entry = [
            'key' => $this->catalogKey(),
            'name' => $this->name,
            'publisher' => $this->publisher,
            'url' => $this->url,
            'license' => $this->license,
        ];
        if (null !== $this->metaImportKey) {
            $entry['importKey'] = $this->metaImportKey;
        }

        return $entry;
    }
}
