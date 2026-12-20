<?php

declare(strict_types=1);

namespace App\Tests\Unit\Place;

use App\Place\PlzDirectory;
use App\Place\PlzQuery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PlzDirectoryTest extends TestCase
{
    private static function directory(): PlzDirectory
    {
        return new PlzDirectory(dirname(__DIR__, 3) . '/resources/plz/places.json');
    }

    public function testFindsPostalCodesFromTheBundledDirectory(): void
    {
        $directory = self::directory();

        $berlin = $directory->find('10317');
        static::assertNotNull($berlin);
        static::assertSame('10317', $berlin->plz);
        static::assertSame('Berlin', $berlin->name);
        static::assertSame('Berlin', $berlin->state);
        static::assertSame(52.4979, $berlin->latitude);
        static::assertSame(13.4908, $berlin->longitude);

        $schwabmuenchen = $directory->find('86830');
        static::assertNotNull($schwabmuenchen);
        static::assertSame('Schwabmünchen', $schwabmuenchen->name);
        static::assertSame('Bayern', $schwabmuenchen->state);

        $dresden = $directory->find('01067');
        static::assertNotNull($dresden);
        static::assertSame('Dresden', $dresden->name);
        static::assertSame('Sachsen', $dresden->state);

        static::assertNull($directory->find('99999'));
        static::assertNull($directory->find('1031'));
    }

    public function testSearchByPostalCodePrefixAndExactCode(): void
    {
        $directory = self::directory();

        $exact = $directory->search('10317');
        static::assertSame('10317', $exact[0]->plz);

        $prefix = $directory->search('1031');
        static::assertSame(
            ['10313', '10315', '10317', '10318', '10319'],
            array_map(static fn($entry): string => $entry->plz, $prefix),
        );
    }

    public function testSearchByPlaceNameIgnoresCaseAndUmlauts(): void
    {
        $directory = self::directory();

        foreach (['Schwabmünchen', 'schwabmunchen', 'SCHWABMUENCHEN'] as $query) {
            $results = $directory->search($query);
            static::assertNotEmpty($results, $query);
            static::assertSame('86830', $results[0]->plz, $query);
        }
        $schwab = array_map(static fn($entry): string => $entry->plz, $directory->search('Schwab'));
        static::assertContains('86830', $schwab);
        foreach (['München', 'munchen', 'muenchen'] as $query) {
            $results = $directory->search($query);
            static::assertNotEmpty($results, $query);
            static::assertSame('80331', $results[0]->plz, $query);
        }
        static::assertSame([], $directory->search('München', 0));
        static::assertSame([], $directory->search('M'));
    }

    public function testSearchMatchesAliasesAndCombinedQueries(): void
    {
        $directory = self::directory();

        $lindenau = $directory->search('Lindenau');
        static::assertNotEmpty($lindenau);
        static::assertSame('01945', $lindenau[0]->plz);

        $mainstockheim = $directory->search('Mainstockheim');
        static::assertNotEmpty($mainstockheim);
        static::assertSame('97320', $mainstockheim[0]->plz);
        static::assertSame('Buchbrunn', $mainstockheim[0]->name);
        static::assertContains('Mainstockheim', $mainstockheim[0]->aliases);
        static::assertSame('Mainstockheim', new PlzQuery('Mainstockheim')->matchedLabel(
            $mainstockheim[0]->name,
            $mainstockheim[0]->aliases,
        ));

        $combined = $directory->search('10317 berlin');
        static::assertSame('10317', $combined[0]->plz);
        static::assertSame([], $directory->search('10317 münchen'));
    }

    public function testSearchRespectsTheLimit(): void
    {
        $results = self::directory()->search('Berlin', 3);
        static::assertCount(3, $results);
        foreach ($results as $entry) {
            static::assertSame('Berlin', $entry->name);
        }
    }

    public function testMatchesChecksPostalCodePrefixAndKnownPlaceLabels(): void
    {
        static::assertTrue(PlzDirectory::matches('10317', ['Berlin', 'Berlin-Lichtenberg'], 'lichtenberg'));
        static::assertTrue(PlzDirectory::matches('10317', ['Berlin'], '1031'));
        static::assertTrue(PlzDirectory::matches('10317', ['Berlin'], '10317 berlin'));
        static::assertFalse(PlzDirectory::matches('10317', [], '10317'));
        static::assertFalse(PlzDirectory::matches('10317', ['Berlin'], '1'));
        static::assertFalse(PlzDirectory::matches('10317', ['Berlin'], 'Hamburg'));
    }

    public function testNearestFindsTheClosestPostalCode(): void
    {
        $directory = self::directory();

        $berlin = $directory->nearest(52.4979, 13.4908);
        static::assertNotNull($berlin);
        static::assertSame('10317', $berlin->plz);

        $schwabmuenchen = $directory->nearest(48.179, 10.757);
        static::assertNotNull($schwabmuenchen);
        static::assertSame('86830', $schwabmuenchen->plz);

        static::assertNull($directory->nearest(48.8566, 2.3522));
        static::assertNull($directory->nearest(52.6, 13.4, 1.0));
        static::assertNull($directory->nearest(54.0, 6.0, 5.0));
    }

    public function testLoadsCustomDirectoryAndSkipsInvalidRows(): void
    {
        $file = sys_get_temp_dir() . '/plz-directory-' . uniqid() . '.json';
        file_put_contents($file, json_encode([
            'places' => [
                '12345' => ['Testort', 'Testland', 51.5, 10.5, ['Altname', '', 7, 'Altname']],
                '99999' => ['', '', 'x', 'y'],
                'abcde' => ['Nope', 'X', 1.0, 1.0],
            ],
        ], JSON_THROW_ON_ERROR));

        try {
            $directory = new PlzDirectory($file);
            $entry = $directory->find('12345');
            static::assertNotNull($entry);
            static::assertSame('Testort', $entry->name);
            static::assertSame('Testland', $entry->state);
            static::assertNotNull($directory->search('altname')[0] ?? null);
            static::assertSame('12345', $directory->search('altname')[0]->plz);
            static::assertNull($directory->find('abcde'));
            $fallbackName = $directory->find('99999');
            static::assertNotNull($fallbackName);
            static::assertSame('99999', $fallbackName->name);
            static::assertNull($fallbackName->state);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testMissingDirectoryThrows(): void
    {
        $directory = new PlzDirectory(sys_get_temp_dir() . '/does-not-exist-' . uniqid() . '.json');

        $this->expectException(RuntimeException::class);
        $directory->find('10317');
    }
}
