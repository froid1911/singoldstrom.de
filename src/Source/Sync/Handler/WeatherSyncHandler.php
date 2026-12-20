<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Place\PlaceResolver;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use App\Weather\WeatherUpdater;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class WeatherSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private WeatherUpdater $updater,
        private PlaceResolver $places,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'weather';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        $run = $this->updater->updateIfDue($context->place ?? $this->places->defaultPlace());

        return null === $run ? new SourceSyncResult(true, message: 'weather not due') : SourceSyncResult::fromRun($run);
    }
}
