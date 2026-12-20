<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Import\ChargingImporter;
use App\Import\NationalChargingImporter;
use App\Place\PlaceResolver;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class ChargingSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private ChargingImporter $importer,
        private NationalChargingImporter $germany,
        private PlaceResolver $places,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'charging';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        if (null === $context->payload) {
            return new SourceSyncResult(false, message: 'Payload required for the charging import.');
        }
        if ('germany' === $context->option('scope') || 'aggregate' === $context->option('mode')) {
            return SourceSyncResult::fromArray($this->germany->import($context->payload));
        }
        $run = $this->importer->import($context->payload, $context->place ?? $this->places->defaultPlace());

        return SourceSyncResult::fromRun($run);
    }
}
