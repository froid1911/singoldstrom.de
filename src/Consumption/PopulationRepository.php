<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Enum\PlaceKind;

/**
 * Looks up the bundled Destatis population (GV-ISys) by place kind: municipalities via AGS, districts via the
 * `kreis-XXXXX` key, states by name and the national total.
 */
final readonly class PopulationRepository
{
    public function __construct(
        private PopulationFile $file,
    ) {}

    /**
     * @return array{name: string, population: int, scope: string}|null
     */
    public function find(Place $place, ?string $ags): ?array
    {
        $data = $this->file->data();
        if (null === $data) {
            return null;
        }

        return match ($place->kind) {
            PlaceKind::Country => self::row('Deutschland', $data['country'] ?? null, 'country'),
            PlaceKind::State => $this->state($data, $place),
            PlaceKind::Kreis => $this->kreis($data, $place),
            default => $this->municipality($data, $ags),
        };
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{name: string, population: int, scope: string}|null
     */
    private function state(array $data, Place $place): ?array
    {
        $states = is_array($data['states'] ?? null) ? $data['states'] : [];
        $wanted = mb_strtolower(trim($place->state ?? $place->name));
        foreach ($states as $row) {
            if (!is_array($row) || mb_strtolower(trim((string) ($row['name'] ?? ''))) !== $wanted) {
                continue;
            }

            return self::row((string) $row['name'], $row['population'] ?? null, 'state');
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{name: string, population: int, scope: string}|null
     */
    private function kreis(array $data, Place $place): ?array
    {
        if (1 !== preg_match('/^kreis-(\d{5})$/', $place->plz, $matches)) {
            return null;
        }
        $kreise = is_array($data['kreise'] ?? null) ? $data['kreise'] : [];

        return self::row($place->name, $kreise[$matches[1]] ?? null, 'kreis');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{name: string, population: int, scope: string}|null
     */
    private function municipality(array $data, ?string $ags): ?array
    {
        if (null === $ags || 1 !== preg_match('/^\d{8}$/', $ags)) {
            return null;
        }
        $municipalities = is_array($data['municipalities'] ?? null) ? $data['municipalities'] : [];
        $row = $municipalities[$ags] ?? null;
        if (!is_array($row)) {
            return null;
        }

        return self::row((string) ($row['name'] ?? ''), $row['population'] ?? null, 'municipality');
    }

    /**
     * @return array{name: string, population: int, scope: string}|null
     */
    private static function row(string $name, mixed $population, string $scope): ?array
    {
        if ('' === $name || !is_numeric($population) || $population <= 0) {
            return null;
        }

        return ['name' => $name, 'population' => (int) $population, 'scope' => $scope];
    }
}
