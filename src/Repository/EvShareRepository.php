<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EvShare;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EvShare>
 */
class EvShareRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EvShare::class);
    }

    /**
     * @return array<string, EvShare> "ags|YYYY-MM" => row
     */
    public function findIndexed(): array
    {
        $indexed = [];
        foreach ($this->findAll() as $row) {
            $indexed[$row->ags . '|' . $row->period->format('Y-m')] = $row;
        }

        return $indexed;
    }

    /**
     * @return list<EvShare>
     */
    public function findAllOrdered(): array
    {
        return $this->findBy([], ['ags' => 'ASC', 'period' => 'ASC']);
    }

    public function latestFetchedAt(): ?DateTimeImmutable
    {
        $row = $this->findOneBy([], ['fetchedAt' => 'DESC']);

        return $row?->fetchedAt;
    }

    public function latestFetchedAtFor(string $ags): ?DateTimeImmutable
    {
        $row = $this->findOneBy(['ags' => $ags], ['fetchedAt' => 'DESC']);

        return $row?->fetchedAt;
    }
}
