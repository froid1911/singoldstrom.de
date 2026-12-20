<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Charging\ChargingDownloader;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ChargingCommandsTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__ . '/../../Fixtures/charging';

    private function tester(string $command): CommandTester
    {
        return new CommandTester(new Application(static::bootKernel())->find($command));
    }

    public function testExtractWritesJson(): void
    {
        $output = sys_get_temp_dir() . '/charging-' . uniqid() . '.json';
        $tester = $this->tester('app:charging:extract');
        $tester->execute(['source' => self::FIXTURES . '/ladesaeulenregister.csv', '--output' => $output]);

        $tester->assertCommandIsSuccessful();
        $data = json_decode((string) file_get_contents($output), true, flags: JSON_THROW_ON_ERROR);
        static::assertCount(4, $data['stations']);
        static::assertSame(5.0, $data['meta']['radiusKm']);
        unlink($output);
    }

    public function testExtractAllWritesNdjson(): void
    {
        $output = sys_get_temp_dir() . '/charging-all-' . uniqid() . '.ndjson';
        $tester = $this->tester('app:charging:extract');
        $tester->execute([
            'source' => self::FIXTURES . '/ladesaeulenregister.csv',
            '--output' => $output,
            '--all' => true,
        ]);

        $tester->assertCommandIsSuccessful();
        $lines = file($output, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        static::assertIsArray($lines);
        static::assertCount(6, $lines);
        $meta = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR);
        static::assertTrue($meta['meta']['national']);
        static::assertNull($meta['meta']['plz']);
        static::assertSame(5, $meta['meta']['scanned']);
        $stations = array_map(
            static fn(string $line): mixed => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            array_slice($lines, 1),
        );
        static::assertSame(
            ['900001', '900002', '900003', '900004', '900006'],
            array_map(static fn(mixed $station): string => (string) $station['externalId'], $stations),
        );
        unlink($output);
    }

    public function testExtractWithDownload(): void
    {
        $kernel = static::bootKernel();
        $page = '<a href="https://example.org/Ladesaeulenregister_2026.csv">CSV</a>';
        $csv = (string) file_get_contents(self::FIXTURES . '/ladesaeulenregister.csv');
        static::getContainer()->set(ChargingDownloader::class, new ChargingDownloader(new MockHttpClient([
            new MockResponse($page),
            new MockResponse($csv),
        ]), 'https://example.org/'));
        $source = sys_get_temp_dir() . '/lsr-' . uniqid() . '.csv';
        $output = $source . '.json';

        $tester = new CommandTester(new Application($kernel)->find('app:charging:extract'));
        $tester->execute(['source' => $source, '--output' => $output, '--download' => true]);

        $tester->assertCommandIsSuccessful();
        $data = json_decode((string) file_get_contents($output), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('Ladesaeulenregister_2026.csv', $data['meta']['source']);
        unlink($source);
        unlink($output);
    }

    public function testExtractFailures(): void
    {
        $tester = $this->tester('app:charging:extract');
        $tester->execute(['source' => '/does/not/exist.csv']);
        static::assertSame(1, $tester->getStatusCode());

        $tester->execute([
            'source' => self::FIXTURES . '/ladesaeulenregister-alt.csv',
            '--output' => sys_get_temp_dir() . '/x.json',
        ]);
        static::assertSame(0, $tester->getStatusCode());

        $far = sys_get_temp_dir() . '/far-' . uniqid() . '.csv';
        file_put_contents($far, "Betreiber;Breitengrad;Längengrad;Anschlussleistung\nX;52.5;13.4;22\n");
        $tester->execute(['source' => $far, '--output' => sys_get_temp_dir() . '/x.json']);
        static::assertSame(1, $tester->getStatusCode());
        static::assertStringContainsString('No charging stations', $tester->getDisplay());
        unlink($far);
    }

    public function testImport(): void
    {
        $tester = $this->tester('app:charging:import');
        $tester->execute(['file' => self::FIXTURES . '/charging-schwabmuenchen.json']);
        $tester->assertCommandIsSuccessful();
        static::assertStringContainsString('4 charging stations', $tester->getDisplay());

        $tester->execute(['file' => '/does/not/exist.json']);
        static::assertSame(1, $tester->getStatusCode());

        $empty = sys_get_temp_dir() . '/empty-' . uniqid() . '.json';
        file_put_contents($empty, '{"stations": []}');
        $tester->execute(['file' => $empty]);
        static::assertSame(1, $tester->getStatusCode());
        unlink($empty);
    }
}
