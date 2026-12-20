<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DailyGeneration;
use App\Entity\Place;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DailyGeneration>
 */
class DailyGenerationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DailyGeneration::class);
    }

    public function findOneByDay(Place $place, DateTimeImmutable $localDay): ?DailyGeneration
    {
        return $this->findOneBy(['place' => $place, 'day' => self::date($localDay)]);
    }

    /**
     * @return list<DailyGeneration> ordered by day, up to and including the given local day
     */
    public function findUntil(Place $place, DateTimeImmutable $localDay): array
    {
        /** @var list<DailyGeneration> */
        return $this
            ->createQueryBuilder('d')
            ->where('d.place = :place')
            ->andWhere('d.day <= :day')
            ->setParameter('place', $place)
            ->setParameter('day', self::date($localDay), Types::DATE_IMMUTABLE)
            ->orderBy('d.day', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** DATE columns have no zone: compare the local calendar date */
    private static function date(DateTimeImmutable $localDay): DateTimeImmutable
    {
        return new DateTimeImmutable($localDay->format('Y-m-d'));
    }
}
