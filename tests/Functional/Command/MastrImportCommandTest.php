<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class MastrImportCommandTest extends KernelTestCase
{
    private function tester(): CommandTester
    {
        return new CommandTester(new Application(static::bootKernel())->find('app:mastr:import'));
    }

    public function testImportsFixture(): void
    {
        $tester = $this->tester();
        $tester->execute(['file' => __DIR__ . '/../../Fixtures/mastr/mastr-schwabmuenchen.json']);

        $tester->assertCommandIsSuccessful();
        static::assertStringContainsString('7 PV units', $tester->getDisplay());
    }

    public function testFailsForMissingFile(): void
    {
        $tester = $this->tester();
        $tester->execute(['file' => '/does/not/exist.json']);

        static::assertSame(1, $tester->getStatusCode());
    }

    public function testFailsForRejectedPayload(): void
    {
        $file = sys_get_temp_dir() . '/mastr-' . uniqid() . '.json';
        file_put_contents($file, '{"pvUnits": []}');

        $tester = $this->tester();
        $tester->execute(['file' => $file, '--force' => true]);
        unlink($file);

        static::assertSame(1, $tester->getStatusCode());
        static::assertStringContainsString('pvUnits', $tester->getDisplay());
    }
}
