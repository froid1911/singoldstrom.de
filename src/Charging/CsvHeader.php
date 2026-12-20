<?php

declare(strict_types=1);

namespace App\Charging;

/**
 * Column positions of the Ladesäulenregister CSV, found by (normalised) header name.
 */
final readonly class CsvHeader
{
    /** Field => accepted header names (normalised, see normalize()) */
    private const array COLUMNS = [
        'id' => ['ladeeinrichtungsid'],
        'operator' => ['betreiber'],
        'street' => ['strasse'],
        'houseNumber' => ['hausnummer'],
        'postalCode' => ['postleitzahl'],
        'city' => ['ort'],
        'latitude' => ['breitengrad'],
        'longitude' => ['laengengrad'],
        'power' => ['nennleistungladeeinrichtungkw', 'anschlussleistung', 'anschlussleistungkw'],
        'points' => ['anzahlladepunkte'],
        'type' => ['artderladeeinrichtung', 'normalladeeinrichtung'],
        'commissioned' => ['inbetriebnahmedatum'],
        'status' => ['status'],
    ];

    public const array REQUIRED = ['operator', 'latitude', 'longitude', 'power'];

    /**
     * @param array<string, int> $map field => column index
     * @param list<int> $connectorColumns
     */
    private function __construct(
        private array $map,
        public array $connectorColumns,
    ) {}

    /**
     * @param list<string> $cells
     */
    public function value(array $cells, string $field): string
    {
        return array_key_exists($field, $this->map) ? trim($cells[$this->map[$field]] ?? '') : '';
    }

    public static function normalize(string $header): string
    {
        $header = mb_strtolower(trim($header, " \t\n\r\0\x0B\u{FEFF}"));
        $header = strtr($header, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return (string) preg_replace('/[^a-z0-9]/', '', $header);
    }

    /**
     * @param list<string> $cells
     *
     * @return self|null null if this is not the header row
     */
    public static function detect(array $cells): ?self
    {
        $normalized = array_map(self::normalize(...), $cells);
        $map = array_filter(
            array_map(static fn(array $aliases): ?int => self::find($normalized, $aliases), self::COLUMNS),
            static fn(?int $index): bool => null !== $index,
        );

        if ([] !== array_diff(self::REQUIRED, array_keys($map))) {
            return null;
        }

        return new self($map, self::connectorColumns($normalized));
    }

    /**
     * @param list<string> $normalized
     * @param list<string> $aliases
     */
    private static function find(array $normalized, array $aliases): ?int
    {
        $found = array_intersect($normalized, $aliases);

        return [] === $found ? null : array_key_first($found);
    }

    /**
     * @param list<string> $normalized
     *
     * @return list<int> indexes of "Steckertypen1" … "Steckertypen6"
     */
    private static function connectorColumns(array $normalized): array
    {
        $columns = [];
        foreach ($normalized as $index => $cell) {
            if (1 !== preg_match('/^steckertypen\d+$/', $cell)) {
                continue;
            }

            $columns[] = $index;
        }

        return $columns;
    }

    /**
     * Unique connector types of all "Steckertypen" columns (cells may list several, comma-separated).
     *
     * @param list<string> $cells
     *
     * @return list<string>
     */
    public function connectors(array $cells): array
    {
        $types = [];
        foreach ($this->connectorColumns as $index) {
            array_push($types, ...explode(',', $cells[$index] ?? ''));
        }

        return array_values(array_unique(array_filter(
            array_map(trim(...), $types),
            static fn(string $type): bool => '' !== $type,
        )));
    }
}
