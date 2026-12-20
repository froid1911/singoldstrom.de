<?php

declare(strict_types=1);

namespace App\Place;

use App\Api\Aggregate;

/**
 * Collects and caps the individually visible plant points of city/borough regions.
 */
final class RegionPointAggregator
{
    /** @var list<array<array-key, mixed>> */
    private array $points = [];

    /**
     * @param list<array<array-key, mixed>> $points
     */
    public function add(array $points): void
    {
        array_push($this->points, ...$points);
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    public function result(int $maxPoints): array
    {
        if (0 === $maxPoints || [] === $this->points) {
            return [];
        }
        $points = $this->points;
        usort(
            $points,
            static fn(array $a, array $b): int => (
                [
                    Aggregate::float($b, 'kw'),
                    Aggregate::text($a, 'id') ?? '',
                ] <=> [
                    Aggregate::float($a, 'kw'),
                    Aggregate::text($b, 'id') ?? '',
                ]
            ),
        );

        return array_slice($points, 0, $maxPoints);
    }
}
