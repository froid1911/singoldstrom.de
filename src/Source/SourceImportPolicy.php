<?php

declare(strict_types=1);

namespace App\Source;

/**
 * Freshness rules for an ImportRun-backed source. Thresholds remain configurable; the policy only chooses which
 * configured threshold group and failure semantics apply.
 */
final readonly class SourceImportPolicy
{
    public function __construct(
        public SourceFreshness $freshness,
        public bool $failureIsRed = true,
        public bool $nationwideFallback = false,
    ) {}
}
