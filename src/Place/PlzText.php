<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Substring and prefix matching against normalized name variants.
 */
final class PlzText
{
    /**
     * @param list<string> $haystacks
     * @param list<string> $needles
     */
    public static function containsAny(array $haystacks, array $needles): bool
    {
        foreach ($haystacks as $haystack) {
            foreach ($needles as $needle) {
                if ('' !== $needle && str_contains($haystack, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param list<string> $haystacks
     * @param list<string> $needles
     */
    public static function startsWithAny(array $haystacks, array $needles): bool
    {
        foreach ($haystacks as $haystack) {
            foreach ($needles as $needle) {
                if ('' !== $needle && str_starts_with($haystack, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }
}
