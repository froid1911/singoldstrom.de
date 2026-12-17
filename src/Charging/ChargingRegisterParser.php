<?php

declare(strict_types=1);

namespace App\Charging;

use App\Enum\ChargingType;
use DateTimeImmutable;
use DateTimeZone;
use Generator;
use RuntimeException;

/**
 * Reads the CSV export of the Ladesäulenregister. Columns are found by header name (see CsvHeader),
 * because names and order change between exports; the header row is searched, since the file starts
 * with a few lines of notes. Windows-1252 and UTF-8 (with or without BOM) are supported.
 */
final class ChargingRegisterParser
{
    /**
     * @return Generator<int, ChargingStationRecord>
     */
    public function parse(string $file): Generator
    {
        $handle = fopen($file, 'rb');
        if (false === $handle) {
            throw new RuntimeException('Cannot open ' . $file);
        }

        try {
            $header = null;
            while (false !== ($line = fgets($handle))) {
                $cells = self::cells($line);
                if (null === $header) {
                    $header = CsvHeader::detect($cells);
                    continue;
                }

                $record = $this->record($cells, $header);
                if (null !== $record) {
                    yield $record;
                }
            }

            if (null === $header) {
                throw new RuntimeException(
                    'No header row with ' . implode(', ', CsvHeader::REQUIRED) . ' found in ' . $file,
                );
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return list<string>
     */
    private static function cells(string $line): array
    {
        $utf8 = mb_check_encoding($line, 'UTF-8')
            ? $line
            : (string) mb_convert_encoding($line, 'UTF-8', 'Windows-1252');
        $cells = [];
        foreach (str_getcsv($utf8, ';', '"', '') as $cell) {
            $cells[] = (string) $cell;
        }

        return $cells;
    }

    /**
     * @param list<string> $cells
     */
    private function record(array $cells, CsvHeader $header): ?ChargingStationRecord
    {
        $latitude = self::number($header->value($cells, 'latitude'));
        $longitude = self::number($header->value($cells, 'longitude'));
        $operator = $header->value($cells, 'operator');
        if (
            null === $latitude
            || null === $longitude
            || '' === $operator
            || !self::operating($header->value($cells, 'status'))
        ) {
            return null;
        }

        $power = self::number($header->value($cells, 'power')) ?? 0.0;
        $street = trim($header->value($cells, 'street') . ' ' . $header->value($cells, 'houseNumber'));
        $postalCode = $header->value($cells, 'postalCode');
        $id = $header->value($cells, 'id');

        return new ChargingStationRecord(
            externalId: '' !== $id
                ? $id
                : substr(sha1(implode('|', [$operator, $street, $postalCode, $latitude, $longitude])), 0, 20),
            operator: $operator,
            street: $street,
            postalCode: $postalCode,
            city: $header->value($cells, 'city'),
            latitude: $latitude,
            longitude: $longitude,
            totalPowerKw: $power,
            chargePointCount: max(1, (int) (self::number($header->value($cells, 'points')) ?? 1)),
            connectorTypes: $header->connectors($cells),
            type: self::type($header->value($cells, 'type'), $power),
            commissionedAt: self::date($header->value($cells, 'commissioned')),
        );
    }

    /** Empty status (older exports) counts as operating */
    private static function operating(string $status): bool
    {
        return '' === $status || str_starts_with(mb_strtolower($status), 'in betrieb');
    }

    /** „Schnellladeeinrichtung“, or > 22 kW when the export has no type column */
    private static function type(string $label, float $power): ChargingType
    {
        $label = mb_strtolower($label);
        $fast = str_contains($label, 'schnell') || '' === $label && $power > 22.0;

        return $fast ? ChargingType::Fast : ChargingType::Normal;
    }

    /** German number format: "1.234,5" → 1234.5; plain "48.17" stays as is */
    public static function number(string $value): ?float
    {
        $value = trim($value);
        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private static function date(string $value): ?DateTimeImmutable
    {
        foreach (['!d.m.Y', '!Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value, new DateTimeZone('UTC'));
            if (false !== $date) {
                return $date;
            }
        }

        return null;
    }
}
