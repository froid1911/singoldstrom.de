<?php

declare(strict_types=1);

namespace App\Estimation;

use App\Entity\GenerationEstimate;
use App\Entity\Place;
use App\Repository\GenerationEstimateRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Stores per-timestamp generation estimates; satellite corrections are never overwritten by forecasts.
 */
final readonly class GenerationEstimateStore
{
    public const string SOURCE = 'open-meteo';
    public const string SOURCE_SATELLITE = 'satellite';

    public function __construct(
        private GenerationEstimateRepository $estimates,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {}

    /**
     * @param array<int, array{kw: float, irradiance: float}> $values
     */
    public function store(Place $place, array $values, string $source): int
    {
        if ([] === $values) {
            return 0;
        }

        $timestamps = array_keys($values);
        $from = new DateTimeImmutable('@' . min($timestamps));
        $to = new DateTimeImmutable('@' . (max($timestamps) + 1));
        $existing = $this->estimates->findIndexedBetween($place, $from, $to);
        $now = $this->clock->now();

        foreach ($values as $timestamp => $value) {
            $estimate = $existing[$timestamp] ?? null;
            if (null !== $estimate) {
                // Measured beats modelled: the forecast never overwrites a satellite correction
                if (self::SOURCE === $source && self::SOURCE_SATELLITE === $estimate->source) {
                    continue;
                }
                $estimate->update($value['kw'], $value['irradiance'], $source, $now);
                continue;
            }
            $this->entityManager->persist(
                new GenerationEstimate(
                    $place,
                    new DateTimeImmutable('@' . $timestamp),
                    $value['kw'],
                    $value['irradiance'],
                    $source,
                    $now,
                ),
            );
        }
        $this->entityManager->flush();

        return count($values);
    }
}
