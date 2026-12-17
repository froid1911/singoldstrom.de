<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\ImportRun;

/**
 * Dispatched after every import, successful or not (aggregates, notifications).
 */
final readonly class ImportFinishedEvent
{
    public function __construct(
        public ImportRun $run,
    ) {}
}
