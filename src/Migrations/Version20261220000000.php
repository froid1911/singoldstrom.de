<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Region places (Germany, states, districts/cities, Berlin boroughs) and their cached MaStR aggregates.
 */
final class Version20261220000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Region places and region aggregates';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql("ALTER TABLE place MODIFY plz VARCHAR(64) NOT NULL, ADD kind VARCHAR(16) DEFAULT 'plz' NOT NULL");
        $this->addSql(<<<'SQL'
            CREATE TABLE region_aggregate (
                region_key VARCHAR(64) NOT NULL,
                data JSON NOT NULL,
                imported_at DATETIME NOT NULL,
                PRIMARY KEY (region_key)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('DROP TABLE region_aggregate');
        $this->addSql("ALTER TABLE place DROP kind, MODIFY plz VARCHAR(5) NOT NULL");
    }
}
