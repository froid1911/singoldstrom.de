<?php

declare(strict_types=1);

namespace App\Tests\Unit\Mastr;

use App\Mastr\DistrictResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DistrictResolverTest extends TestCase
{
    /**
     * @return iterable<array{?string, string}>
     */
    public static function places(): iterable
    {
        yield [null, 'Schwabmünchen'];
        yield ['', 'Schwabmünchen'];
        yield ['Schwabmünchen', 'Schwabmünchen'];
        yield ['schwabmünchen', 'Schwabmünchen'];
        yield ['Schwabmünchen-Mittelstetten', 'Mittelstetten'];
        yield ['Schwabmünchen OT Schwabegg', 'Schwabegg'];
        yield ['Schwabmünchen, Birkach', 'Birkach'];
        yield ['Klimmach', 'Klimmach'];
        yield ['OT Birkach', 'Birkach'];
    }

    #[DataProvider('places')]
    public function testResolve(?string $place, string $expected): void
    {
        static::assertSame($expected, new DistrictResolver('Schwabmünchen')->resolve($place));
    }
}
