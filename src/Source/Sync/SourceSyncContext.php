<?php

declare(strict_types=1);

namespace App\Source\Sync;

use App\Entity\Place;
use App\Source\SourceDescriptor;

/**
 * Input for one sync run. Pull sources ignore payload/rawBody; push sources read one of them.
 */
final readonly class SourceSyncContext
{
    /**
     * @param array<array-key, mixed> $options
     */
    public function __construct(
        public SourceDescriptor $source,
        public ?Place $place = null,
        public ?array $payload = null,
        public ?string $rawBody = null,
        public array $options = [],
    ) {}

    public function option(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }
}
