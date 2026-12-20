<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Entity\Place;
use App\Repository\HydroUnitRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Assigns operating hydropower units without a configured HND gauge to a dynamically discovered gauge.
 * The assignment is persisted on the unit and skipped on every later request.
 */
final readonly class HydroGaugeAssigner
{
    public function __construct(
        private HydroConfig $config,
        private HydroUnitRepository $units,
        private HydroGaugeFactory $factory,
        private EntityManagerInterface $entityManager,
    ) {}

    public function assign(Place $place): void
    {
        $changed = false;
        foreach ($this->units->findOperating($place) as $unit) {
            if (null !== $this->config->gaugeOf($unit->mastrNumber) || null !== $unit->gaugeKey) {
                continue;
            }
            $key = $this->factory->resolve($unit, $place);
            if (null === $key) {
                continue;
            }
            $unit->assignGauge($key);
            $changed = true;
        }
        if ($changed) {
            $this->entityManager->flush();
        }
    }
}
