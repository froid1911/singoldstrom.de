<?php

declare(strict_types=1);

namespace App\Place;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Reads, writes and locks the cached region aggregates in the database.
 */
final readonly class RegionAggregateStore
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $key): ?array
    {
        $json = $this->entityManager->getConnection()->fetchOne('SELECT data FROM region_aggregate WHERE region_key = ?', [
            $key,
        ]);
        if (!is_string($json)) {
            return null;
        }
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            return null;
        }
        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function save(string $key, array $data): void
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        try {
            $this->entityManager->getConnection()->executeStatement('INSERT INTO region_aggregate (region_key, data, imported_at) VALUES (?, ?, ?)', [
                $key,
                $json,
                $this->clock->now()->format('Y-m-d H:i:s'),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Another request won the race; both computed the same rows from place_aggregate.
            return;
        }
    }

    /**
     * @return resource|null
     */
    public function lock(string $key)
    {
        $path = rtrim(sys_get_temp_dir(), '/') . '/singoldstrom-region-' . $key . '.lock';
        $handle = fopen($path, 'c');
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
}
