<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class GermanyCommandsTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__ . '/../../Fixtures/mastr';

    public function testMastrAggregateWritesNdjsonForAllPostalCodes(): void
    {
        $output = sys_get_temp_dir() . '/mastr-germany-' . uniqid() . '.ndjson';
        $tester = new CommandTester(new Application(static::bootKernel())->find('app:mastr:aggregate'));
        $tester->execute(['source' => self::FIXTURES, '--output' => $output]);
        $tester->assertCommandIsSuccessful();

        $lines = file($output, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        static::assertIsArray($lines);
        /** @var array<string, mixed> $meta */
        $meta = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR)['meta'] ?? [];
        static::assertSame('mastr', $meta['source']);
        static::assertSame(14, $meta['solar']);
        static::assertSame(6, $meta['storage']);
        static::assertSame(3, $meta['hydro']);
        static::assertSame(0, $meta['skippedWithoutPlz']);
        static::assertSame(4, $meta['places']);
        static::assertSame(5, $meta['points']);
        static::assertIsString($meta['generatedAt']);

        $places = [];
        foreach (array_slice($lines, 1) as $line) {
            /** @var array{plz: string, data: array<string, mixed>} $row */
            $row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $places[(int) $row['plz']] = $row['data'];
        }
        static::assertCount(4, $places);
        /** @var array<string, mixed> $data */
        $data = $places[86830];
        /** @var array<string, mixed> $pv */
        $pv = $data['pv'];
        /** @var array<string, mixed> $operating */
        $operating = $pv['operating'];
        static::assertSame(788.8, $operating['kwp']);
        static::assertSame(6, $operating['units']);
        static::assertSame(0.0, $operating['fallbackKwp']);
        /** @var list<array<string, mixed>> $buckets */
        $buckets = $pv['buckets'];
        static::assertCount(5, $buckets);
        /** @var array<string, mixed> $balcony */
        $balcony = $pv['balcony'];
        /** @var array<string, mixed> $balconyOperating */
        $balconyOperating = $balcony['operating'];
        static::assertSame(1, $balconyOperating['units']);
        static::assertSame(0.8, $balconyOperating['kwp']);
        /** @var list<array<string, mixed>> $points */
        $points = $data['points'];
        static::assertCount(4, $points);
        /** @var array<string, mixed> $storage */
        $storage = $data['storage'];
        /** @var array<string, mixed> $storageOperating */
        $storageOperating = $storage['operating'];
        static::assertSame(524.6, $storageOperating['kwh']);
        static::assertSame(288.0, $storageOperating['kw']);
        static::assertSame(5, $storageOperating['units']);
        /** @var array<string, mixed> $hydro */
        $hydro = $data['hydro'];
        /** @var array<string, mixed> $hydroOperating */
        $hydroOperating = $hydro['operating'];
        static::assertSame(172.0, $hydroOperating['kw']);
        static::assertSame(2, $hydroOperating['units']);
        /** @var array<array-key, mixed> $buildout */
        $buildout = $pv['buildout'];
        $buildoutByYear = [];
        foreach ($buildout as $year => $row) {
            if (!is_array($row)) {
                continue;
            }

            $buildoutByYear[(int) $year] = $row;
        }
        /** @var array<string, mixed> $year2025 */
        $year2025 = $buildoutByYear[2025];
        static::assertSame(4.5, $year2025['removedKwp']);
        static::assertSame(1, $year2025['removedUnits']);

        unlink($output);
    }

    public function testMastrAggregateFailsWithoutSource(): void
    {
        $tester = new CommandTester(new Application(static::bootKernel())->find('app:mastr:aggregate'));
        $tester->execute(['source' => sys_get_temp_dir() . '/does-not-exist-' . uniqid()]);
        static::assertSame(1, $tester->getStatusCode());
        static::assertStringContainsString('Source not found', $tester->getDisplay());
    }
}
