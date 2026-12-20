<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Cron\ConsumptionWarmupJob;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class ConsumptionSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private ConsumptionWarmupJob $warmup,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'consumption';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        $result = $this->warmup->run();

        return new SourceSyncResult(success: 'success' === $result['status'], message: implode(', ', array_map(
            static fn(string $key, string $status): string => $key . ': ' . $status,
            array_keys($result['sources']),
            array_values($result['sources']),
        )));
    }
}
