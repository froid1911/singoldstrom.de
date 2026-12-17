<?php

declare(strict_types=1);

use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

new Dotenv()->bootEnv(dirname(__DIR__) . '/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0o000);
}

/*
 * Fresh schema from the mapping for every run (works with MariaDB and, in sandboxes, SQLite).
 * All migrations are marked as executed afterwards; the CI checks the migrations themselves
 * against MariaDB with doctrine:migrations:migrate and doctrine:schema:validate.
 * DAMA wraps each test in a transaction.
 */
$kernel = new Kernel('test', true);
$kernel->boot();
$entityManager = $kernel->getContainer()->get('doctrine.orm.entity_manager');
assert($entityManager instanceof EntityManagerInterface, 'Entity manager must be available');
$schemaTool = new SchemaTool($entityManager);
$schemaTool->dropDatabase();
$schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

$application = new Application($kernel);
$application->setAutoExit(false);
$application->run(new ArrayInput(['command' => 'doctrine:migrations:sync-metadata-storage']), new NullOutput());
$application->run(new ArrayInput([
    'command' => 'doctrine:migrations:version',
    '--add' => true,
    '--all' => true,
    '--no-interaction' => true,
]), new NullOutput());
$kernel->shutdown();
