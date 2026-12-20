<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Parsed search query: a postal code prefix ("1031", "10317"), a place name ("Berlin", "munchen") or both
 * ("10317 berlin"). Ranks matches for a deterministic suggestion order.
 */
final class PlzQuery
{
    private string $raw;
    private ?string $plzPrefix = null;
    private ?string $text = null;
    /** @var list<string> */
    private array $variants = [];

    public function __construct(string $query)
    {
        $this->raw = trim($query);
        if (1 !== preg_match('/^(\d{2,5})(?:\s+(.+))?$/', $this->raw, $matches)) {
            $this->variants = PlzVariants::of($this->raw);

            return;
        }
        $this->plzPrefix = $matches[1];
        $text = trim($matches[2] ?? '');
        $this->text = '' === $text ? null : $text;
        $this->variants = null === $this->text ? [] : PlzVariants::of($this->text);
    }

    /**
     * Whether the query matches at all (used for already known places with their own labels).
     *
     * @param list<string> $labels display names of a known place
     */
    public function matches(string $plz, array $labels): bool
    {
        if ([] === $labels) {
            return false;
        }

        return null !== $this->rank($plz, $labels[0], array_slice($labels, 1));
    }

    /**
     * @param list<string> $aliases additional place names of the same postal code
     *
     * @return int|null match rank (0 exact postal code, 1 postal code prefix, 2 exact name, 3 name prefix,
     *                  4 name contains or alias prefix, 5 alias contains)
     */
    public function rank(string $plz, string $name, array $aliases = []): ?int
    {
        if (null !== $this->plzPrefix) {
            if (!str_starts_with($plz, $this->plzPrefix)) {
                return null;
            }
            if (
                null !== $this->text
                && !PlzText::containsAny([...PlzVariants::of($name), ...PlzVariants::ofMany($aliases)], $this->variants)
            ) {
                return null;
            }

            return $plz === $this->raw ? 0 : 1;
        }
        $nameVariants = PlzVariants::of($name);
        if ([] !== array_intersect($nameVariants, $this->variants)) {
            return 2;
        }
        if (PlzText::startsWithAny($nameVariants, $this->variants)) {
            return 3;
        }
        if (PlzText::containsAny($nameVariants, $this->variants)) {
            return 4;
        }
        foreach ($aliases as $alias) {
            $aliasVariants = PlzVariants::of($alias);
            if (PlzText::startsWithAny($aliasVariants, $this->variants)) {
                return 4;
            }
            if (PlzText::containsAny($aliasVariants, $this->variants)) {
                return 5;
            }
        }

        return null;
    }

    /**
     * Returns the place name or alias that matched the text part of the query, or null when only digits matched.
     *
     * @param list<string> $aliases additional place names of the same postal code
     */
    public function matchedLabel(string $name, array $aliases = []): ?string
    {
        if ([] === $this->variants) {
            return null;
        }
        foreach ([$name, ...$aliases] as $label) {
            $variants = PlzVariants::of($label);
            if (
                [] !== array_intersect($variants, $this->variants)
                || PlzText::startsWithAny($variants, $this->variants)
                || PlzText::containsAny($variants, $this->variants)
            ) {
                return $label;
            }
        }

        return null;
    }
}
