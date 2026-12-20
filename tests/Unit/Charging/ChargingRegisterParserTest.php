<?php

declare(strict_types=1);

namespace App\Tests\Unit\Charging;

use App\Charging\ChargingExtractor;
use App\Charging\ChargingRegisterParser;
use App\Charging\ChargingStationRecord;
use App\Charging\CsvHeader;
use App\Charging\GeoDistance;
use App\Enum\ChargingType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ChargingRegisterParserTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../Fixtures/charging';

    /**
     * @return list<ChargingStationRecord>
     */
    private static function parse(string $file): array
    {
        return array_values(iterator_to_array(
            new ChargingRegisterParser()->parse(self::FIXTURES . '/' . $file),
            false,
        ));
    }

    /**
     * @param list<ChargingStationRecord> $records
     */
    private static function find(array $records, string $id): ChargingStationRecord
    {
        foreach ($records as $record) {
            if ($record->externalId === $id) {
                return $record;
            }
        }
        static::fail('Record ' . $id . ' not found');
    }

    public function testParsesCurrentFormatInWindows1252(): void
    {
        $records = self::parse('ladesaeulenregister.csv');

        // 900005 is out of service
        static::assertSame(
            ['900001', '900002', '900003', '900004', '900006'],
            array_map(static fn(ChargingStationRecord $record): string => $record->externalId, $records),
        );
        $fast = self::find($records, '900002');
        static::assertSame('Muster Schnellladen GmbH', $fast->operator);
        static::assertSame('Augsburger Straße 40', $fast->street);
        static::assertSame('Schwabmünchen', $fast->city);
        static::assertSame(48.1895, $fast->latitude);
        static::assertSame(600.0, $fast->totalPowerKw);
        static::assertSame(4, $fast->chargePointCount);
        static::assertSame(ChargingType::Fast, $fast->type);
        static::assertSame(['DC Kupplung Combo', 'DC CHAdeMO'], $fast->connectorTypes);
        static::assertSame('2024-07-01', $fast->commissionedAt?->format('Y-m-d'));
        static::assertSame(ChargingType::Normal, self::find($records, '900001')->type);
    }

    public function testParsesOlderFormatWithBomAndHashedIds(): void
    {
        $records = self::parse('ladesaeulenregister-alt.csv');

        static::assertCount(2, $records);
        static::assertSame(20, strlen($records[0]->externalId));
        static::assertSame(22.0, $records[0]->totalPowerKw);
        static::assertSame(ChargingType::Normal, $records[0]->type);
        // No type label: more than 22 kW counts as fast
        static::assertSame(ChargingType::Fast, $records[1]->type);
        static::assertSame('2019-03-15', $records[0]->commissionedAt?->format('Y-m-d'));
    }

    public function testFailsWithoutHeader(): void
    {
        $file = sys_get_temp_dir() . '/no-header-' . uniqid() . '.csv';
        file_put_contents($file, "a;b;c\n1;2;3\n");

        try {
            $this->expectException(RuntimeException::class);
            iterator_to_array(new ChargingRegisterParser()->parse($file));
        } finally {
            unlink($file);
        }
    }

    public function testNumbersAndHeaders(): void
    {
        static::assertSame(1234.5, ChargingRegisterParser::number('1.234,5'));
        static::assertSame(48.17, ChargingRegisterParser::number('48.17'));
        static::assertNull(ChargingRegisterParser::number(''));
        static::assertSame(
            'nennleistungladeeinrichtungkw',
            CsvHeader::normalize("\u{FEFF}Nennleistung Ladeeinrichtung [kW]"),
        );
        static::assertNull(CsvHeader::detect(['Betreiber', 'Breitengrad']));
    }

    public function testExtractorKeepsStationsWithinRadius(): void
    {
        $result = new ChargingExtractor(new ChargingRegisterParser(), 5.0)->extract(
            self::FIXTURES . '/ladesaeulenregister.csv',
            48.1789,
            10.7578,
        );

        static::assertSame(5, $result['scanned']);
        static::assertCount(4, $result['stations']);
        static::assertEqualsWithDelta(11.8, GeoDistance::km(48.1789, 10.7578, 48.2719, 10.8347), 0.1);
        static::assertSame(0.0, GeoDistance::km(48.0, 10.0, 48.0, 10.0));
    }
}
