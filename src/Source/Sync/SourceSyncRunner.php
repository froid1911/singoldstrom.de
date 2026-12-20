<?php

declare(strict_types=1);

namespace App\Source\Sync;

use App\Entity\Place;
use App\Repository\ImportRunRepository;
use App\Source\SourceRegistry;

/**
 * Resolves the source descriptor and its sync handler, runs the sync and persists incremental metadata on the
 * resulting ImportRun when the handler returned any.
 */
final readonly class SourceSyncRunner
{
    public function __construct(
        private SourceRegistry $sources,
        private SourceSyncRegistry $handlers,
        private ImportRunRepository $importRuns,
    ) {}

    /**
     * @param array<array-key, mixed>|null $payload
     * @param array<string, mixed> $options
     */
    public function sync(
        string $key,
        ?Place $place = null,
        ?array $payload = null,
        ?string $rawBody = null,
        array $options = [],
    ): SourceSyncResult {
        $source = $this->sources->find($key);
        if (null === $source) {
            return new SourceSyncResult(false, message: sprintf('Unknown source "%s".', $key));
        }
        $handler = $this->handlers->handler($key);
        if (null === $handler) {
            return new SourceSyncResult(false, message: sprintf('No sync handler registered for "%s".', $key));
        }
        $result = $handler->sync(new SourceSyncContext($source, $place, $payload, $rawBody, $options));
        if (
            null !== $result->run
            && (
                null !== $result->cursor
                || null !== $result->etag
                || null !== $result->checksum
                || null !== $result->dataUntil
            )
        ) {
            $result->run->recordSyncState($result->cursor, $result->etag, $result->checksum, $result->dataUntil);
            $this->importRuns->save($result->run);
        }

        return $result;
    }
}
