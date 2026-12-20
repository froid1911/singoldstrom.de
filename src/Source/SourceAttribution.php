<?php

declare(strict_types=1);

namespace App\Source;

/**
 * Public attribution of a data source: display name, publisher, URL and licence.
 */
final readonly class SourceAttribution
{
    public function __construct(
        public string $name,
        public string $publisher,
        public string $url,
        public string $license,
    ) {}
}
