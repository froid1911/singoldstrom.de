<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Case- and diacritics-insensitive variants of place names ("München" -> "munchen" and "muenchen").
 */
final class PlzVariants
{
    private const array FOLD = [
        'ä' => 'a',
        'ö' => 'o',
        'ü' => 'u',
        'ß' => 'ss',
        'é' => 'e',
        'è' => 'e',
        'ê' => 'e',
        'á' => 'a',
        'à' => 'a',
        'â' => 'a',
        'í' => 'i',
        'ì' => 'i',
        'î' => 'i',
        'ó' => 'o',
        'ò' => 'o',
        'ô' => 'o',
        'ú' => 'u',
        'ù' => 'u',
        'û' => 'u',
        'ñ' => 'n',
        'ç' => 'c',
        'ë' => 'e',
        'ï' => 'i',
        'ÿ' => 'y',
        '-' => ' ',
        '_' => ' ',
        '/' => ' ',
    ];

    private const array EXPAND = [
        'ä' => 'ae',
        'ö' => 'oe',
        'ü' => 'ue',
        'ß' => 'ss',
        'é' => 'e',
        'è' => 'e',
        'ê' => 'e',
        'á' => 'a',
        'à' => 'a',
        'â' => 'a',
        'í' => 'i',
        'ì' => 'i',
        'î' => 'i',
        'ó' => 'o',
        'ò' => 'o',
        'ô' => 'o',
        'ú' => 'u',
        'ù' => 'u',
        'û' => 'u',
        'ñ' => 'n',
        'ç' => 'c',
        'ë' => 'e',
        'ï' => 'i',
        'ÿ' => 'y',
        '-' => ' ',
        '_' => ' ',
        '/' => ' ',
    ];

    /**
     * @return list<string>
     */
    public static function of(string $text): array
    {
        $lower = mb_strtolower(trim($text));
        $variants = [];
        foreach ([$lower, strtr($lower, self::FOLD), strtr($lower, self::EXPAND)] as $variant) {
            $variant = trim((string) preg_replace('/\s+/', ' ', $variant));
            if ('' !== $variant) {
                $variants[$variant] = $variant;
            }
        }

        return array_values($variants);
    }

    /**
     * @param list<string> $labels
     *
     * @return list<string> normalized variants of all labels
     */
    public static function ofMany(array $labels): array
    {
        $variants = [];
        foreach ($labels as $label) {
            foreach (self::of($label) as $variant) {
                $variants[$variant] = $variant;
            }
        }

        return array_values($variants);
    }
}
