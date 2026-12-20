<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Plants\PlantKind;
use App\Plants\PlantVisibility;

/**
 * Applies the plant map display rule to the collected point candidates and groups them by postal code.
 */
final readonly class PointFinalizer
{
    public function __construct(
        private PlantVisibility $visibility,
    ) {}

    /**
     * @param list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float, 6: ?float, 7: ?string, 8: string}> $candidates
     * @param array<string, array{name: string, naturalPerson: bool}> $operators
     *
     * @return array<int|string, list<array<string, mixed>>> postal code => points, largest first
     */
    public function settle(array $candidates, array $operators): array
    {
        $byPlz = [];
        foreach ($candidates as $candidate) {
            $point = $this->point($candidate, $operators);
            if (null !== $point) {
                $byPlz[$candidate[0]][] = $point;
            }
        }
        foreach ($byPlz as &$points) {
            usort($points, static fn(array $a, array $b): int => [$b['kw'], $a['id']] <=> [$a['kw'], $b['id']]);
        }
        unset($points);

        return $byPlz;
    }

    /**
     * @param array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float, 6: ?float, 7: ?string, 8: string} $candidate
     * @param array<string, array{name: string, naturalPerson: bool}> $operators
     *
     * @return array<string, mixed>|null
     */
    private function point(array $candidate, array $operators): ?array
    {
        [$plz, $number, $kind, $lat, $lon, $kw, $kwh, $commissioned, $operatorNumber] = $candidate;
        $operator = $operators[$operatorNumber] ?? null;
        $organisation = null !== $operator && !$operator['naturalPerson'];
        $name = $organisation && '' !== $operator['name'] ? $operator['name'] : null;
        $decision = $this->visibility->decide(PlantKind::from($kind), $organisation, true, $lat, $lon, $name);
        if (!$decision->point) {
            return null;
        }

        return [
            'id' => $number,
            'kind' => $kind,
            'latitude' => round($lat, 5),
            'longitude' => round($lon, 5),
            'kw' => round($kw, 1),
            'kwh' => null === $kwh ? null : round($kwh, 1),
            'commissioned' => $commissioned,
            'name' => $decision->showName ? $name : null,
            'municipal' => false,
        ];
    }
}
