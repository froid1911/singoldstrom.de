<?php

declare(strict_types=1);

namespace App\Place;

use App\Enum\PlaceKind;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Bundled directory of multi-postal-code regions: Germany, the federal states, districts/cities and Berlin's boroughs.
 * Used for search, region aggregates and area places (`?area=...`).
 */
final class RegionDirectory
{
    /** @var array<string, RegionEntry>|null */
    private ?array $regions = null;

    private readonly RegionDirectoryLoader $loader;

    public function __construct(#[Autowire('%kernel.project_dir%/resources/plz/regions.json')] string $file)
    {
        $this->loader = new RegionDirectoryLoader($file);
    }

    public function find(string $key): ?RegionEntry
    {
        return $this->entries()[$key] ?? null;
    }

    /**
     * @return list<RegionEntry>
     */
    public function all(): array
    {
        return array_values($this->entries());
    }

    /**
     * @return list<RegionEntry>
     */
    public function children(string $parentKey): array
    {
        $children = array_values(array_filter(
            $this->entries(),
            static fn(RegionEntry $entry): bool => $entry->parent === $parentKey,
        ));
        usort(
            $children,
            static fn(RegionEntry $a, RegionEntry $b): int => [$a->displayName, $a->key] <=> [$b->displayName, $b->key],
        );

        return $children;
    }

    /**
     * Regions matching a query by name/display name. Ranks: 1 exact, 2 prefix, 4 contains.
     *
     * @return list<array{rank: int, entry: RegionEntry}>
     */
    public function ranked(string $query, int $limit = 12): array
    {
        $trimmed = trim($query);
        if (mb_strlen($trimmed) < 2 || $limit < 1) {
            return [];
        }
        $needles = PlzVariants::of($trimmed);
        $matches = [];
        foreach ($this->entries() as $entry) {
            $rank = self::rank($entry, $needles);
            if (null !== $rank) {
                $matches[] = ['rank' => $rank, 'entry' => $entry];
            }
        }
        usort($matches, static fn(array $a, array $b): int => self::matchKey($a) <=> self::matchKey($b));

        return array_slice($matches, 0, $limit);
    }

    /**
     * @param array{rank: int, entry: RegionEntry} $match
     *
     * @return array{int, int, int, string}
     */
    private static function matchKey(array $match): array
    {
        $entry = $match['entry'];

        return [$match['rank'], self::kindPriority($entry->kind), mb_strlen($entry->displayName), $entry->key];
    }

    /**
     * @param list<string> $needles
     */
    private static function rank(RegionEntry $entry, array $needles): ?int
    {
        $labels = [$entry->displayName];
        if ($entry->name !== $entry->displayName) {
            $labels[] = $entry->name;
        }
        if (null !== $entry->district && '' !== $entry->district) {
            $labels[] = $entry->district;
        }
        $best = null;
        foreach ($labels as $label) {
            $variants = PlzVariants::of($label);
            if ([] !== array_intersect($variants, $needles)) {
                return 1;
            }
            if (PlzText::startsWithAny($variants, $needles)) {
                $best = 2;
                continue;
            }
            if (null === $best && PlzText::containsAny($variants, $needles)) {
                $best = 4;
            }
        }

        return $best;
    }

    private static function kindPriority(PlaceKind $kind): int
    {
        return match ($kind) {
            PlaceKind::Country => 0,
            PlaceKind::City => 1,
            PlaceKind::District => 2,
            PlaceKind::Kreis => 3,
            PlaceKind::State => 4,
            PlaceKind::Plz => 5,
        };
    }

    /**
     * @return array<string, RegionEntry>
     */
    private function entries(): array
    {
        return $this->regions ??= $this->loader->load();
    }
}
