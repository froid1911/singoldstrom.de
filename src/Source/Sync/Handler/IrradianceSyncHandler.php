<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Estimation\IrradianceUpdater;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class IrradianceSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private IrradianceUpdater $updater,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'irradiance';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        return SourceSyncResult::fromRun($this->updater->update($context->place));
    }
}
