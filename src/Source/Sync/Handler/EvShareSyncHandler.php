<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\EvShare\EvShareUpdater;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class EvShareSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private EvShareUpdater $updater,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'evShare';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        return SourceSyncResult::fromRun($this->updater->update());
    }
}
