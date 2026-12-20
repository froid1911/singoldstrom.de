<?php

declare(strict_types=1);

namespace App\Source;

/**
 * Declares how a source contributes to the stale-data banner. Thresholds that remain global stay in configuration;
 * the policy selects the rule family and optional per-source overrides.
 */
final readonly class SourceHealthPolicy
{
    public function __construct(
        public string $label,
        public SourceHealthKind $kind,
        public bool $placeScoped = false,
        public ?int $maxAgeDays = null,
        public int $priority = 0,
    ) {}
}
