<?php

declare(strict_types=1);

namespace App\Source;

/**
 * Optional metadata exposed through /api/meta for source presentation, import status mapping and footer visibility.
 */
final readonly class SourceCatalogMeta
{
    public function __construct(
        public ?string $importKey = null,
        public bool $inFooter = true,
        public bool $modified = false,
        public ?string $dataStatusLabel = null,
        public ?SourceDataStatusFormat $dataStatusFormat = null,
    ) {}
}
