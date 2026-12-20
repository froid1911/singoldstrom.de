<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MarketDay;
use App\Entity\Place;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Dates are local calendar days: pass the local date (Europe/Berlin), Doctrine stores only Y-m-d.
 *
 * @extends ServiceEntityRepository<MarketDay>
 */
class MarketDayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MarketDay::class);
    }

    /**
     * @return list<MarketDay> ordered by date, from inclusive
     */
    public function findFrom(Place $place, DateTimeImmutable $from): array
    {
        /** @var list<MarketDay> */
        return $this
            ->createQueryBuilder('d')
            ->where('d.place = :place')
            ->andWhere('d.date >= :from')
            ->setParameter('place', $place)
            ->setParameter('from', $from, Types::DATE_IMMUTABLE)
            ->orderBy('d.date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByDate(Place $place, DateTimeImmutable $date): ?MarketDay
    {
        /** @var MarketDay|null */
        return $this
            ->createQueryBuilder('d')
            ->where('d.place = :place')
            ->andWhere('d.date = :date')
            ->setParameter('place', $place)
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findLatestComputedAt(Place $place): ?DateTimeImmutable
    {
        /** @var MarketDay|null $latest */
        $latest = $this
            ->createQueryBuilder('d')
            ->where('d.place = :place')
            ->setParameter('place', $place)
            ->orderBy('d.computedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $latest?->computedAt;
    }
}
