<?php

declare(strict_types=1);

namespace App\Cron;

use App\EvShare\EvShareUpdater;

/**
 * Fetches the KBA electric car share and wraps the import run in the common cron result.
 */
final readonly class EvShareCronJob
{
    public function __construct(
        private EvShareUpdater $updater,
    ) {}

    public function run(): CronRunResult
    {
        $run = $this->updater->update();

        return new CronRunResult($run->status, $run->rowCount, $run->message);
    }
}
