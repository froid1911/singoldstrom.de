<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220010001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store open import source keys and incremental sync metadata on import_run.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\AbstractMySQLPlatform, 'Migrations are written for MariaDB.');
        $this->addSql(<<<'SQL'
            ALTER TABLE import_run
                ADD sync_cursor VARCHAR(255) DEFAULT NULL,
                ADD sync_etag VARCHAR(255) DEFAULT NULL,
                ADD sync_checksum VARCHAR(64) DEFAULT NULL,
                ADD data_until DATETIME DEFAULT NULL,
                CHANGE type type VARCHAR(64) NOT NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\AbstractMySQLPlatform, 'Migrations are written for MariaDB.');
        $this->addSql(<<<'SQL'
            ALTER TABLE import_run
                DROP sync_cursor,
                DROP sync_etag,
                DROP sync_checksum,
                DROP data_until,
                CHANGE type type VARCHAR(16) NOT NULL
            SQL);
    }
}
