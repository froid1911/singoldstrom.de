<?php

declare(strict_types=1);

namespace App\Tests\Functional\Monitoring;

use App\Entity\ImportRun;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Monitoring\AdminNotifier;
use App\Monitoring\DataHealth;
use App\Monitoring\StaleDataMonitor;
use App\Repository\ImportRunRepository;
use App\Tests\Functional\EstimationTestCase;
use DateTimeImmutable;
use Override;
use Psr\Cache\CacheItemPoolInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

final class MonitoringTest extends EstimationTestCase
{
    #[Override]
    protected function setUp(): void
    {
        static::bootKernel();
        $pool = static::getContainer()->get('cache.monitoring');
        static::assertInstanceOf(CacheItemPoolInterface::class, $pool);
        $pool->clear();
        static::ensureKernelShutdown();
    }

    private static function saveSuccessful(string $type, string $startedAt): void
    {
        $run = self::newRun($type, $startedAt);
        $run->succeed(1, new DateTimeImmutable($startedAt));
        self::persistRun($run);
    }

    private static function saveFailed(string $type, string $startedAt): void
    {
        $run = self::newRun($type, $startedAt);
        $run->fail('kaputt', new DateTimeImmutable($startedAt));
        self::persistRun($run);
    }

    private static function newRun(string $type, string $startedAt): ImportRun
    {
        return new ImportRun(
            $type,
            new DateTimeImmutable($startedAt),
            ImportType::EV_SHARE === $type ? null : self::defaultPlace(),
        );
    }

    private static function persistRun(ImportRun $run): void
    {
        $repository = static::getContainer()->get(ImportRunRepository::class);
        static::assertInstanceOf(ImportRunRepository::class, $repository);
        $repository->save($run);
    }

    /**
     * @return list<string>
     */
    private static function problems(): array
    {
        $health = static::getContainer()->get(DataHealth::class);
        static::assertInstanceOf(DataHealth::class, $health);

        return $health->problems(self::defaultPlace());
    }

    public function testHealthyData(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        self::saveSuccessful(ImportType::IRRADIANCE, '2026-12-17 10:45 UTC');
        self::saveSuccessful(ImportType::MASTR, '2026-12-13 03:00 UTC');

        static::assertSame([], self::problems());
    }

    public function testMissingPricesForTomorrowAfterTheStaleHour(): void
    {
        static::mockTime('2026-12-17 14:30:00 UTC'); // 15:30 local
        static::bootKernel();
        self::saveSuccessful(ImportType::IRRADIANCE, '2026-12-17 14:15 UTC');

        static::assertSame(['Die Strompreise für morgen fehlen.'], self::problems());
    }

    public function testNoPriceWarningBeforeTheStaleHour(): void
    {
        static::mockTime('2026-12-17 13:30:00 UTC'); // 14:30 local
        static::bootKernel();
        self::saveSuccessful(ImportType::IRRADIANCE, '2026-12-17 13:15 UTC');

        static::assertSame([], self::problems());
    }

    public function testStaleCronAndFailedImports(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        self::saveSuccessful(ImportType::IRRADIANCE, '2026-12-17 09:30 UTC');
        self::saveSuccessful(ImportType::MASTR, '2026-12-13 03:00 UTC');
        self::saveFailed(ImportType::MASTR, '2026-12-14 03:00 UTC');
        self::saveSuccessful(ImportType::CHARGING, '2026-11-01 03:00 UTC');

        static::assertSame(
            [
                'Die Einstrahlung wurde seit über 60 Minuten nicht aktualisiert.',
                'Der letzte Import der Anlagendaten ist fehlgeschlagen.',
                'Die Ladesäulendaten sind älter als 14 Tage.',
            ],
            self::problems(),
        );
    }

    public function testElectricCarShareMayBeAQuarterOld(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        self::saveSuccessful(ImportType::IRRADIANCE, '2026-12-17 10:45 UTC');
        self::saveSuccessful(ImportType::EV_SHARE, '2026-09-01 03:00 UTC');

        static::assertSame([], self::problems());
    }

    public function testStaleElectricCarShare(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        self::saveSuccessful(ImportType::IRRADIANCE, '2026-12-17 10:45 UTC');
        self::saveSuccessful(ImportType::EV_SHARE, '2026-08-01 03:00 UTC');

        static::assertSame(['Die E-Auto-Daten sind älter als 120 Tage.'], self::problems());
    }

    public function testSummaryShowsStaleDataAndMonitorMailsAdminOnce(): void
    {
        static::mockTime(self::NOW);
        $client = static::createClient();
        $client->disableReboot();

        $client->request('GET', '/api/summary');
        $status = json_decode((string) $client->getResponse()->getContent(), true)['dataStatus'];
        static::assertTrue($status['stale']);
        static::assertCount(1, $status['problems']);
        static::assertEmailCount(0);

        $monitor = static::getContainer()->get(StaleDataMonitor::class);
        static::assertInstanceOf(StaleDataMonitor::class, $monitor);
        $monitor->checkDefaultPlace();
        static::assertEmailCount(1);
        $email = static::getMailerMessage();
        static::assertNotNull($email);
        static::assertEmailSubjectContains($email, 'Daten veraltet');
        static::assertEmailAddressContains($email, 'To', 'admin@example.org');

        // Throttled: same problem, still only one mail in total
        $monitor->checkDefaultPlace();
        static::assertEmailCount(1);
    }

    public function testFailedImportSendsMail(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $run = new ImportRun(ImportType::CHARGING, new DateTimeImmutable(self::NOW), self::defaultPlace());
        $run->fail('CSV kaputt', new DateTimeImmutable(self::NOW));

        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        static::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->dispatch(new ImportFinishedEvent($run));

        static::assertEmailCount(1);
        $email = static::getMailerMessage();
        static::assertNotNull($email);
        static::assertEmailSubjectContains($email, 'Import charging fehlgeschlagen');
        static::assertEmailTextBodyContains($email, 'CSV kaputt');

        // Successful runs and empty problem lists do not mail
        $ok = new ImportRun(ImportType::CHARGING, new DateTimeImmutable(self::NOW), self::defaultPlace());
        $ok->succeed(1, new DateTimeImmutable(self::NOW));
        $dispatcher->dispatch(new ImportFinishedEvent($ok));
        $notifier = static::getContainer()->get(AdminNotifier::class);
        static::assertInstanceOf(AdminNotifier::class, $notifier);
        $notifier->notifyStale([]);
        static::assertEmailCount(1);
    }

    public function testFailedImportMailNamesThePlaceAndThrottlesTheDefaultPlaceSeparately(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        static::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $resolver = static::getContainer()->get(\App\Place\PlaceResolver::class);
        static::assertInstanceOf(\App\Place\PlaceResolver::class, $resolver);
        $berlin = $resolver->findOrCreate('10317');
        static::assertNotNull($berlin);

        $first = new ImportRun(ImportType::MASTR, new DateTimeImmutable(self::NOW), self::defaultPlace());
        $first->fail('kaputt', new DateTimeImmutable(self::NOW));
        $dispatcher->dispatch(new ImportFinishedEvent($first));
        static::assertEmailCount(1);
        $firstMail = static::getMailerMessage();
        static::assertNotNull($firstMail);
        static::assertEmailSubjectContains($firstMail, 'Schwabmünchen');
        static::assertEmailTextBodyContains($firstMail, 'Schwabmünchen (86830)');

        $second = new ImportRun(ImportType::MASTR, new DateTimeImmutable(self::NOW), $berlin);
        $second->fail('kaputt', new DateTimeImmutable(self::NOW));
        $dispatcher->dispatch(new ImportFinishedEvent($second));
        static::assertEmailCount(2);
        $messages = static::getMailerMessages();
        static::assertCount(2, $messages);
        $secondMail = $messages[1] ?? null;
        static::assertNotNull($secondMail);
        static::assertEmailSubjectContains($secondMail, 'Berlin');
        static::assertEmailTextBodyContains($secondMail, 'Berlin (10317)');

        $third = new ImportRun(ImportType::MASTR, new DateTimeImmutable(self::NOW), $berlin);
        $third->fail('kaputt', new DateTimeImmutable(self::NOW));
        $dispatcher->dispatch(new ImportFinishedEvent($third));
        static::assertEmailCount(2);
    }

    public function testFailedImportsOfOtherPlacesShareOneThrottleSoVisitorsCannotFloodTheMailbox(): void
    {
        static::mockTime(self::NOW);
        static::bootKernel();
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        static::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $resolver = static::getContainer()->get(\App\Place\PlaceResolver::class);
        static::assertInstanceOf(\App\Place\PlaceResolver::class, $resolver);
        $fail = static function (?\App\Entity\Place $place) use ($dispatcher): void {
            $run = new ImportRun(ImportType::IRRADIANCE, new DateTimeImmutable(self::NOW), $place);
            $run->fail('429 Too Many Requests', new DateTimeImmutable(self::NOW));
            $dispatcher->dispatch(new ImportFinishedEvent($run));
        };

        // Visitor-triggered failures for many postal codes: one mail, which says that more are held back
        foreach (['10317', '80331', '20095'] as $plz) {
            $fail($resolver->findOrCreate($plz));
        }
        static::assertEmailCount(1);
        $mail = static::getMailerMessage();
        static::assertNotNull($mail);
        static::assertEmailTextBodyContains($mail, 'Berlin');
        static::assertEmailTextBodyContains($mail, 'anderen Orten');

        // ...but they cannot hide a failure of the default place or of a nationwide import
        $fail(self::defaultPlace());
        $fail(null);
        static::assertEmailCount(3);
    }
}
