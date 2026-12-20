<?php

declare(strict_types=1);

namespace App\Source;

/**
 * Spatial, delivery and cadence capabilities of a source, kept separate from its attribution and aliases.
 */
final readonly class SourceCapabilities
{
    public function __construct(
        public SourceScope $scope = SourceScope::Global,
        public SourceDelivery $delivery = SourceDelivery::OnDemand,
        public SourceCadence $cadence = SourceCadence::AdHoc,
    ) {}
}
