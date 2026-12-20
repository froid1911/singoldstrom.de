<?php

declare(strict_types=1);

namespace App\Estimation;

use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Entity\PvUnit;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Repository\PvUnitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Aggregates operating PV units into orientation buckets after each successful MaStR import.
 */
final readonly class OrientationBucketBuilder
{
    public function __construct(
        private PvUnitRepository $pvUnits,
        private OrientationMapper $mapper,
        private EntityManagerInterface $entityManager,
    ) {}

    #[AsEventListener]
    public function onImportFinished(ImportFinishedEvent $event): void
    {
        if (
            ImportType::MASTR === $event->run->type
            && ImportStatus::Success === $event->run->status
            && null !== $event->run->place
        ) {
            $this->rebuild($event->run->place);
        }
    }

    /**
     * @param list<PvUnit> $units
     *
     * @return list<OrientationBucket>
     */
    public function aggregate(array $units, Place $place): array
    {
        /** @var array<string, array{plane: PlaneOfArray, kwp: float, units: int}> $buckets */
        $buckets = [];
        foreach ($units as $unit) {
            foreach ($this->mapper->planes($unit->orientation, $unit->tilt) as $plane) {
                $key = $plane->key();
                $buckets[$key] ??= ['plane' => $plane, 'kwp' => 0.0, 'units' => 0];
                $buckets[$key]['kwp'] += $unit->grossKwp * $plane->weight;
                $buckets[$key]['units']++;
            }
        }
        ksort($buckets);

        return array_values(array_map(
            static fn(array $bucket): OrientationBucket => new OrientationBucket(
                $place,
                $bucket['plane']->azimuth,
                $bucket['plane']->tilt,
                $bucket['plane']->factor,
                round($bucket['kwp'], 3),
                $bucket['units'],
            ),
            $buckets,
        ));
    }

    public function rebuild(Place $place): int
    {
        $buckets = $this->aggregate($this->pvUnits->findOperating($place), $place);

        $this->entityManager->wrapInTransaction(function () use ($buckets, $place): void {
            $this->entityManager
                ->createQuery('DELETE FROM ' . OrientationBucket::class . ' b WHERE b.place = :place')
                ->setParameter('place', $place)
                ->execute();
            foreach ($buckets as $bucket) {
                $this->entityManager->persist($bucket);
            }
        });

        return count($buckets);
    }
}
