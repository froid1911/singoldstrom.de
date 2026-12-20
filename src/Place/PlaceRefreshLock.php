<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Repository\ImportRunRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Per-place file lock and run-state polling for the lazy refresh: only one request refreshes a place; parallel
 * requests wait (bounded) until the run finished in the other process.
 */
final readonly class PlaceRefreshLock
{
    private const int STALE_SECONDS = 600;
    private const int RETRY_SECONDS = 120;
    /** How long a parallel visitor waits for the refresh of the request that holds the lock */
    public const int WAIT_SECONDS = 12;
    private const int POLL_MICROSECONDS = 200_000;

    public function __construct(
        private ImportRunRepository $importRuns,
        private ClockInterface $clock,
    ) {}

    /**
     * @return resource|null the locked handle, or null when another request is already refreshing the place
     */
    public function acquire(Place $place)
    {
        $path = rtrim(sys_get_temp_dir(), '/') . '/singoldstrom-place-' . $place->plz . '.lock';
        $handle = fopen($path, 'c');
        if (false === $handle) {
            return null;
        }
        if (flock($handle, LOCK_EX | LOCK_NB)) {
            return $handle;
        }
        fclose($handle);

        return null;
    }

    /**
     * @param resource $handle
     */
    public function release($handle): void
    {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    public function waitForResult(Place $place): void
    {
        $deadline = microtime(true) + self::WAIT_SECONDS;
        while (microtime(true) < $deadline) {
            usleep(self::POLL_MICROSECONDS);
            if ($this->isFresh($place) || $this->recentlyFailed($place)) {
                return;
            }
        }
    }

    /**
     * Polls the run state without ORM hydration: the request holding the lock commits its run in another process.
     */
    public function isFresh(Place $place): bool
    {
        $state = $this->importRuns->latestState(ImportType::IRRADIANCE, $place);
        if (null === $state || ImportStatus::Success->value !== $state['status'] || $state['rowCount'] <= 0) {
            return false;
        }
        $at = $state['finishedAt'] ?? $state['startedAt'];

        return ($this->clock->now()->getTimestamp() - $at->getTimestamp()) < self::STALE_SECONDS;
    }

    public function recentlyFailed(Place $place): bool
    {
        $state = $this->importRuns->latestState(ImportType::IRRADIANCE, $place);
        if (null === $state || ImportStatus::Failed->value !== $state['status']) {
            return false;
        }

        return ($this->clock->now()->getTimestamp() - $state['startedAt']->getTimestamp()) < self::RETRY_SECONDS;
    }
}
