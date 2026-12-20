<?php

declare(strict_types=1);

namespace App\Cron;

use App\Enum\ImportStatus;

/**
 * Result of a scheduled job, independent of the HTTP response mapping.
 */
final readonly class CronRunResult
{
    public function __construct(
        public ImportStatus $status,
        public int $rowCount,
        public ?string $message,
    ) {}
}
