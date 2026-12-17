<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\ImportRun;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ImportRunTest extends TestCase
{
    public function testLifecycle(): void
    {
        $run = new ImportRun(ImportType::Mastr, new DateTimeImmutable('2026-12-13 03:00'));
        static::assertSame(ImportStatus::Running, $run->status);

        $run->succeed(42, new DateTimeImmutable('2026-12-13 03:01'), 'ok');
        static::assertSame(ImportStatus::Success, $run->status);
        static::assertSame(42, $run->rowCount);

        $run->fail(str_repeat('x', 3000), new DateTimeImmutable('2026-12-13 03:02'));
        static::assertSame(ImportStatus::Failed, $run->status);
        static::assertSame(2000, mb_strlen((string) $run->message));
    }
}
