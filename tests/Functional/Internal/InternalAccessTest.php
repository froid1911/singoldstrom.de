<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Deploy\MigrationRunner;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;

final class InternalAccessTest extends WebTestCase
{
    public function testMigrateRequiresBearerToken(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/internal/migrate');
        static::assertResponseStatusCodeSame(401);
        static::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');

        $client->request('POST', '/api/internal/migrate', server: ['HTTP_AUTHORIZATION' => 'Bearer wrong']);
        static::assertResponseStatusCodeSame(401);

        // Query tokens only work for cron endpoints
        $client->request('POST', '/api/internal/migrate?token=test-import-token');
        static::assertResponseStatusCodeSame(401);
    }

    public function testMigrateRunsMigrationsAndRemovesStaleCaches(): void
    {
        $client = static::createClient();
        $runner = $this->createStub(MigrationRunner::class);
        $runner->method('migrate')->willReturn(['exitCode' => 0, 'output' => 'done']);
        static::getContainer()->set(MigrationRunner::class, $runner);

        $cacheDir = static::getContainer()->getParameter('kernel.cache_dir');
        static::assertIsString($cacheDir);
        $stale = dirname($cacheDir) . '/test-oldbuild';
        new Filesystem()->mkdir($stale);

        $client->request('POST', '/api/internal/migrate', server: ['HTTP_AUTHORIZATION' => 'Bearer test-import-token']);

        static::assertResponseIsSuccessful();
        static::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        static::assertSame('ok', $data['status']);
        static::assertSame(['test-oldbuild'], $data['removedCaches']);
        static::assertDirectoryDoesNotExist($stale);
    }

    public function testMigrateReportsFailure(): void
    {
        $client = static::createClient();
        $runner = $this->createStub(MigrationRunner::class);
        $runner->method('migrate')->willReturn(['exitCode' => 1, 'output' => 'boom']);
        static::getContainer()->set(MigrationRunner::class, $runner);

        $client->request('POST', '/api/internal/migrate', server: ['HTTP_AUTHORIZATION' => 'Bearer test-import-token']);

        static::assertResponseStatusCodeSame(500);
    }

    public function testRealMigrationRunnerSucceeds(): void
    {
        static::bootKernel();
        $runner = static::getContainer()->get(MigrationRunner::class);
        static::assertInstanceOf(MigrationRunner::class, $runner);
        // No migrations are pending in the test schema built by tests/bootstrap.php
        static::assertSame(0, $runner->migrate()['exitCode']);
    }
}
