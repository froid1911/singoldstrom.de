<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\Aggregate;
use PHPUnit\Framework\TestCase;

final class AggregateTest extends TestCase
{
    public function testSectionReturnsNestedArraysOnly(): void
    {
        $data = ['a' => ['x' => 1], 'b' => 'text', 'c' => [1, 2]];

        static::assertSame(['x' => 1], Aggregate::section($data, 'a'));
        static::assertSame([], Aggregate::section($data, 'b'));
        static::assertSame([], Aggregate::section($data, 'missing'));
        static::assertSame([], Aggregate::section('not-an-array', 'a'));
        static::assertSame([], Aggregate::section(null, 'a'));
    }

    public function testNumericReadersHandleMissingAndForeignTypes(): void
    {
        $data = ['float' => 12.5, 'int' => 7, 'numeric' => '3.5', 'bool' => true, 'text' => 'abc'];

        static::assertSame(12.5, Aggregate::float($data, 'float'));
        static::assertSame(3.5, Aggregate::float($data, 'numeric'));
        static::assertSame(0.0, Aggregate::float($data, 'text'));
        static::assertSame(0.0, Aggregate::float($data, 'missing'));
        static::assertSame(0.0, Aggregate::float($data, 'bool'));

        static::assertSame(7, Aggregate::int($data, 'int'));
        static::assertSame(3, Aggregate::int($data, 'numeric'));
        static::assertSame(0, Aggregate::int($data, 'text'));
        static::assertSame(0, Aggregate::int($data, 'bool'));
    }

    public function testTextAndListReaders(): void
    {
        $data = ['name' => 'Solar GmbH', 'empty' => '', 'number' => 5];

        static::assertSame('Solar GmbH', Aggregate::text($data, 'name'));
        static::assertNull(Aggregate::text($data, 'empty'));
        static::assertNull(Aggregate::text($data, 'number'));
        static::assertNull(Aggregate::text($data, 'missing'));

        static::assertSame([['a' => 1], ['b' => 2]], Aggregate::list([['a' => 1], 'scalar', ['b' => 2], null]));
        static::assertSame([], Aggregate::list('nope'));
    }
}
