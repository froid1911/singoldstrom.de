<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Parsed directory row stored in memory: entry fields plus normalized search labels.
 */
final readonly class PlzEntryData
{
    /**
     * @param list<string> $aliases
     * @param list<string> $search normalized variants of name and aliases
     */
    public function __construct(
        public string $plz,
        public string $name,
        public ?string $state,
        public float $latitude,
        public float $longitude,
        public array $aliases,
        public array $search,
    ) {}

    /**
     * @param array<array-key, mixed> $raw
     */
    public static function fromArray(string $plz, array $raw): self
    {
        $name = is_string($raw[0] ?? null) && '' !== $raw[0] ? $raw[0] : $plz;
        $state = is_string($raw[1] ?? null) && '' !== $raw[1] ? $raw[1] : null;
        $latitude = is_numeric($raw[2] ?? null) ? (float) $raw[2] : 0.0;
        $longitude = is_numeric($raw[3] ?? null) ? (float) $raw[3] : 0.0;
        $aliases = [];
        foreach (is_array($raw[4] ?? null) ? $raw[4] : [] as $alias) {
            if (!(is_string($alias) && '' !== $alias && $alias !== $name)) {
                continue;
            }

            $aliases[] = $alias;
        }

        return new self(
            $plz,
            $name,
            $state,
            $latitude,
            $longitude,
            $aliases,
            PlzVariants::ofMany([$name, ...$aliases]),
        );
    }

    public function toEntry(): PlzDirectoryEntry
    {
        return new PlzDirectoryEntry(
            $this->plz,
            $this->name,
            $this->state,
            $this->latitude,
            $this->longitude,
            $this->aliases,
        );
    }
}
