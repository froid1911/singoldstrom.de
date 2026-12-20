<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Review\ReferenceYearUpdater;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class ReferenceYearSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private ReferenceYearUpdater $updater,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'referenceYear';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        $run = $this->updater->updateIfDue();

        return null === $run
            ? new SourceSyncResult(true, message: 'reference year not due')
            : SourceSyncResult::fromRun($run);
    }
}
