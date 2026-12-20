<?php

declare(strict_types=1);

namespace App\Source\Sync;

use App\Entity\ImportRun;
use App\Enum\ImportStatus;
use DateTimeImmutable;

/**
 * Uniform result of a source sync handler, including optional incremental-sync metadata for ImportRun.
 */
final readonly class SourceSyncResult
{
    public function __construct(
        public bool $success,
        public int $rowCount = 0,
        public ?string $message = null,
        public ?ImportRun $run = null,
        public ?string $cursor = null,
        public ?string $etag = null,
        public ?string $checksum = null,
        public ?DateTimeImmutable $dataUntil = null,
    ) {}

    public static function fromRun(ImportRun $run): self
    {
        return new self(
            success: ImportStatus::Success === $run->status,
            rowCount: $run->rowCount,
            message: $run->message,
            run: $run,
        );
    }

    /**
     * @param array{status?: string, rowCount?: int, message?: string|null} $result
     */
    public static function fromArray(array $result): self
    {
        return new self(
            success: 'success' === ($result['status'] ?? 'failed'),
            rowCount: (int) ($result['rowCount'] ?? 0),
            message: $result['message'] ?? null,
        );
    }
}
