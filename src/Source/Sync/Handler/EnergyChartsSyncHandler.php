<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Grid\GridSignalUpdater;
use App\Place\PlaceResolver;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class EnergyChartsSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private GridSignalUpdater $updater,
        private PlaceResolver $places,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'energy-charts';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        $message = $this->updater->updateIfDue($context->place ?? $this->places->defaultPlace());

        return new SourceSyncResult(true, message: '' === $message ? 'grid signals not due' : $message);
    }
}
