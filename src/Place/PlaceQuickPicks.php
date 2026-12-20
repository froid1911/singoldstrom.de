<?php

declare(strict_types=1);

namespace App\Place;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Configurable quick-pick regions for the place switcher. The frontend receives the list through the server-rendered
 * shell and /api/places/quick-picks, so adding or removing a city needs no frontend change.
 */
final readonly class PlaceQuickPicks
{
    public function __construct(
        private RegionDirectory $regions,
        /** @var list<array{key?: mixed, name?: mixed}> */
        #[Autowire('%app.place.quick_picks%')]
        private array $configured,
    ) {}

    /**
     * @return list<array{key: string, name: string}>
     */
    public function all(): array
    {
        $picks = [];
        foreach ($this->configured as $pick) {
            $key = $pick['key'] ?? null;
            if (!is_string($key) || null === $this->regions->find($key)) {
                continue;
            }
            $name = is_string($pick['name'] ?? null) && '' !== $pick['name']
                ? $pick['name']
                : $this->regions->find($key)?->displayName;
            if (null !== $name && '' !== $name) {
                $picks[] = ['key' => $key, 'name' => $name];
            }
        }

        return $picks;
    }
}
