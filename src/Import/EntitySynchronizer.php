<?php

declare(strict_types=1);

namespace App\Import;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Brings a table in line with a full snapshot: create new, update existing, remove missing.
 */
final readonly class EntitySynchronizer
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @template E of object
     * @template R of object
     *
     * @param array<string, E> $existing entities indexed by number
     * @param array<string, R> $records records indexed by number
     * @param callable(R): E $create
     * @param callable(E, R): void $update
     */
    public function sync(array $existing, array $records, callable $create, callable $update): void
    {
        foreach ($records as $number => $record) {
            $entity = $existing[$number] ?? null;
            if (null === $entity) {
                $this->entityManager->persist($create($record));
                continue;
            }
            $update($entity, $record);
            unset($existing[$number]);
        }
        foreach ($existing as $entity) {
            $this->entityManager->remove($entity);
        }
        $this->entityManager->flush();
    }
}
