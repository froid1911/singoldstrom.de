<?php

declare(strict_types=1);

namespace App\Mastr;

/**
 * Decides whether a MaStR unit belongs to a place: by Gemeindeschlüssel when the place has one, or by postal code
 * (always as fallback when the key is missing; the only criterion for places that are only known by their PLZ).
 * Postal-code hits with another key are reported for the plausibility check.
 */
final readonly class MunicipalityFilter
{
    public const string BY_KEY = 'key';
    public const string BY_POSTAL_CODE = 'postal_code';
    public const string POSTAL_CODE_OTHER_KEY = 'postal_code_other_key';
    public const string NONE = 'none';

    /**
     * @param list<string> $postalCodes
     */
    public function __construct(
        public ?string $municipalityKey,
        public array $postalCodes,
    ) {}

    /**
     * Cheap string check on the raw XML before it is parsed.
     */
    public function mightMatch(string $xml): bool
    {
        if (
            null !== $this->municipalityKey
            && '' !== $this->municipalityKey
            && str_contains($xml, $this->municipalityKey)
        ) {
            return true;
        }

        return array_any($this->postalCodes, static fn(string $postalCode): bool => str_contains($xml, $postalCode));
    }

    /**
     * @param array<string, string> $fields
     *
     * @return self::BY_KEY|self::BY_POSTAL_CODE|self::POSTAL_CODE_OTHER_KEY|self::NONE
     */
    public function classify(array $fields): string
    {
        $key = $fields['Gemeindeschluessel'] ?? null;
        $hasKey = null !== $this->municipalityKey && '' !== $this->municipalityKey;
        $postalMatches = in_array($fields['Postleitzahl'] ?? null, $this->postalCodes, true);

        return match (true) {
            $hasKey && $key === $this->municipalityKey => self::BY_KEY,
            null === $key && $postalMatches => self::BY_POSTAL_CODE,
            // A place without its own AGS is matched by its postal code, whatever key the unit carries
            !$hasKey && $postalMatches => self::BY_POSTAL_CODE,
            $postalMatches => self::POSTAL_CODE_OTHER_KEY,
            default => self::NONE,
        };
    }

    /**
     * @param array<string, string> $fields
     */
    public function matches(array $fields): bool
    {
        $match = $this->classify($fields);

        return self::BY_KEY === $match || self::BY_POSTAL_CODE === $match;
    }
}
