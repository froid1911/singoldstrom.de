<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GenerationEstimate;
use App\Entity\Place;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GenerationEstimate>
 */
class GenerationEstimateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GenerationEstimate::class);
    }

    /**
     * @return list<GenerationEstimate> ordered by time, from inclusive, to exclusive
     */
    public function findBetween(Place $place, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        /** @var list<GenerationEstimate> */
        return $this
            ->createQueryBuilder('g')
            ->where('g.place = :place')
            ->andWhere('g.timestamp >= :from AND g.timestamp < :to')
            ->setParameter('place', $place)
            ->setParameter('from', self::utc($from), Types::DATETIME_IMMUTABLE)
            ->setParameter('to', self::utc($to), Types::DATETIME_IMMUTABLE)
            ->orderBy('g.timestamp', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, GenerationEstimate> indexed by unix timestamp
     */
    public function findIndexedBetween(Place $place, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $indexed = [];
        foreach ($this->findBetween($place, $from, $to) as $estimate) {
            $indexed[$estimate->timestamp->getTimestamp()] = $estimate;
        }

        return $indexed;
    }

    public function findLatestUntil(Place $place, DateTimeImmutable $now): ?GenerationEstimate
    {
        /** @var GenerationEstimate|null */
        return $this
            ->createQueryBuilder('g')
            ->where('g.place = :place')
            ->andWhere('g.timestamp <= :now')
            ->setParameter('place', $place)
            ->setParameter('now', self::utc($now), Types::DATETIME_IMMUTABLE)
            ->orderBy('g.timestamp', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findFirstTimestamp(Place $place): ?DateTimeImmutable
    {
        $first = $this->findOneBy(['place' => $place], ['timestamp' => 'ASC']);

        return $first?->timestamp;
    }

    /**
     * DATETIME columns have no zone: parameters must be in UTC like the stored values.
     */
    private static function utc(DateTimeImmutable $time): DateTimeImmutable
    {
        return $time->setTimezone(new DateTimeZone('UTC'));
    }
}
