<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Tests\Functional\EstimationTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class IrradianceFetchCommandTest extends EstimationTestCase
{
    public function testFetches(): void
    {
        static::mockTime(self::NOW);
        $kernel = static::bootKernel();
        self::importMastrFixture();
        self::mockOpenMeteo();

        $tester = new CommandTester(new Application($kernel)->find('app:irradiance:fetch'));
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        static::assertStringContainsString('383 estimates', $tester->getDisplay());
    }

    public function testFailsWithoutBuckets(): void
    {
        $tester = new CommandTester(new Application(static::bootKernel())->find('app:irradiance:fetch'));
        $tester->execute([]);

        static::assertSame(1, $tester->getStatusCode());
        static::assertStringContainsString('MaStR', $tester->getDisplay());
    }
}
