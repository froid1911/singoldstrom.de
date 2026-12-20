<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Entity\ImportRun;
use App\Enum\ImportType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class SourceSyncCommandTest extends KernelTestCase
{
    private const string FIXTURE = __DIR__ . '/../../Fixtures/mastr/mastr-schwabmuenchen.json';

    private function tester(): CommandTester
    {
        return new CommandTester(new Application(static::bootKernel())->find('app:source:sync'));
    }

    private function mastrRuns(): int
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em->getRepository(ImportRun::class)->count(['type' => ImportType::MASTR]);
    }

    public function testRejectsMalformedPostalCode(): void
    {
        $tester = $this->tester();
        $tester->execute(['source' => 'mastr', '--plz' => '1234', '--payload-file' => self::FIXTURE]);

        static::assertSame(1, $tester->getStatusCode());
        static::assertStringContainsString('5-digit', $tester->getDisplay());
        static::assertSame(0, $this->mastrRuns());
    }

    public function testUnknownPostalCodeFailsInsteadOfWritingIntoTheDefaultPlace(): void
    {
        $tester = $this->tester();
        $tester->execute(['source' => 'mastr', '--plz' => '99999', '--payload-file' => self::FIXTURE]);

        static::assertSame(1, $tester->getStatusCode());
        static::assertStringContainsString('99999', $tester->getDisplay());
        static::assertSame(0, $this->mastrRuns());
    }
}
