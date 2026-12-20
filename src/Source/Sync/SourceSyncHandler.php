<?php

declare(strict_types=1);

namespace App\Source\Sync;

/**
 * Executes the fetch/import lifecycle for one registered source. Handlers are tagged app.source.sync and are invoked
 * through the generic app:source:sync command or /api/internal/source/{key}/sync endpoint.
 */
interface SourceSyncHandler
{
    public function key(): string;

    public function sync(SourceSyncContext $context): SourceSyncResult;
}
