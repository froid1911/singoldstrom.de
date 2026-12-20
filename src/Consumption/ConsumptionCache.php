<?php

declare(strict_types=1);

namespace App\Consumption;

use JsonException;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Small JSON file cache for lazily fetched consumption datasets. Files live outside the deploy payload so they
 * survive FTP deployments; a lock file prevents two first requests from fetching the same source.
 */
final readonly class ConsumptionCache
{
    public function __construct(
        #[Autowire('%app.consumption.cache_directory%')]
        private string $directory,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {}

    /**
     * @return array<string, mixed>|null null when missing, corrupt or older than maxAgeSeconds
     */
    public function readFresh(string $key, int $maxAgeSeconds): ?array
    {
        $data = $this->read($key);
        if (null === $data) {
            return null;
        }
        $fetchedAt = $data['fetchedAt'] ?? null;
        $timestamp = is_string($fetchedAt) ? strtotime($fetchedAt) : false;
        if (false === $timestamp || $timestamp < ($this->clock->now()->getTimestamp() - $maxAgeSeconds)) {
            return null;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function readStale(string $key): ?array
    {
        return $this->read($key);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function write(string $key, array $data): void
    {
        if (!$this->ensureDirectory()) {
            return;
        }
        $data['fetchedAt'] = $this->clock->now()->format(DATE_ATOM);
        $path = $this->path($key);
        $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        } catch (JsonException $exception) {
            $this->logger->warning('Consumption cache encode for {key} failed: {message}', [
                'key' => $key,
                'message' => $exception->getMessage(),
            ]);

            return;
        }
        if (false === file_put_contents($temporary, $json) || !rename($temporary, $path)) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            $this->logger->warning('Consumption cache write for {key} failed.', ['key' => $key]);
        }
    }

    /**
     * @return resource|null
     */
    public function lock(string $key)
    {
        if (!$this->ensureDirectory()) {
            return null;
        }
        $handle = fopen($this->path($key) . '.lock', 'c');
        if (false === $handle) {
            return null;
        }
        if (!flock($handle, LOCK_EX)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    /**
     * @param resource|null $handle
     */
    public function release($handle): void
    {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function read(string $key): ?array
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return null;
        }
        $json = file_get_contents($path);
        if (false === $json) {
            return null;
        }
        try {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
        if (!is_array($data)) {
            return null;
        }
        /** @var array<string, mixed> $data */
        return $data;
    }

    private function ensureDirectory(): bool
    {
        if (is_dir($this->directory)) {
            return true;
        }
        if (mkdir($this->directory, 0o775, true) || is_dir($this->directory)) {
            return true;
        }
        $this->logger->warning('Consumption cache directory cannot be created: {directory}', [
            'directory' => $this->directory,
        ]);

        return false;
    }

    private function path(string $key): string
    {
        return rtrim($this->directory, '/') . '/' . preg_replace('/[^a-z0-9_-]/i', '-', $key) . '.json';
    }
}
