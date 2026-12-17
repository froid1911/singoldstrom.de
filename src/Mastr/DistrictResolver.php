<?php

declare(strict_types=1);

namespace App\Mastr;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Derives the district (Ortsteil) from the "Ort" field of the MaStR, without a hard-coded list.
 * "Schwabmünchen" → "Schwabmünchen", "Schwabmünchen-Mittelstetten" / "Schwabmünchen OT Schwabegg" → "Mittelstetten" / "Schwabegg".
 */
final readonly class DistrictResolver
{
    public function __construct(
        #[Autowire('%app.city.name%')]
        private string $cityName,
    ) {}

    public function resolve(?string $place): string
    {
        $place = trim((string) $place);
        if ('' === $place) {
            return $this->cityName;
        }

        $pattern = '/^' . preg_quote($this->cityName, '/') . '\s*(?:[-,\/]|\bOT\b|\bOrtsteil\b)?\s*/iu';
        $rest = trim((string) preg_replace($pattern, '', $place));
        if ('' === $rest) {
            return $this->cityName;
        }

        $rest = (string) preg_replace('/^(?:OT|Ortsteil)\s+/iu', '', $rest);

        return mb_strtoupper(mb_substr($rest, 0, 1)) . mb_substr($rest, 1);
    }
}
