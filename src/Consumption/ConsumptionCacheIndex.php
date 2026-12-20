<?php

declare(strict_types=1);

namespace App\Consumption;

use JsonException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Reads metadata from the file cache without loading or fetching a consumption dataset. */
final readonly class ConsumptionCacheIndex
{
    public function __construct(
        #[Autowire('%app.consumption.cache_directory%')]
        private string $directory,
    ) {}

    /** Newest fetchedAt of all cache files whose key starts with the prefix. */
    public function latestFetchedAt(string $prefix): ?string
    {
        $best = null;
        $bestTimestamp = null;
        $files = glob(rtrim($this->directory, '/') . '/' . $prefix . '*.json');
        foreach (false === $files ? [] : $files as $path) {
            $json = file_get_contents($path);
            if (false === $json) {
                continue;
            }
            try {
                $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                continue;
            }
            $fetchedAt = is_array($data) ? $data['fetchedAt'] ?? null : null;
            if (!is_string($fetchedAt)) {
                continue;
            }
            $timestamp = strtotime($fetchedAt);
            if (false === $timestamp || null !== $bestTimestamp && $timestamp <= $bestTimestamp) {
                continue;
            }
            $best = $fetchedAt;
            $bestTimestamp = $timestamp;
        }

        return $best;
    }
}
