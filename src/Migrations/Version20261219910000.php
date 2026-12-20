<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Nationwide data: per-postal-code MaStR aggregates and all public charging stations of Germany.
 */
final class Version20261219910000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Postal code aggregates and nationwide charging stations';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql(<<<'SQL'
            CREATE TABLE place_aggregate (
                plz VARCHAR(5) NOT NULL,
                data JSON NOT NULL,
                imported_at DATETIME NOT NULL,
                PRIMARY KEY (plz)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE national_charging_station (
                id INT AUTO_INCREMENT NOT NULL,
                external_id VARCHAR(64) NOT NULL,
                operator VARCHAR(255) NOT NULL,
                street VARCHAR(255) NOT NULL,
                postal_code VARCHAR(10) NOT NULL,
                city VARCHAR(100) NOT NULL,
                latitude DOUBLE PRECISION NOT NULL,
                longitude DOUBLE PRECISION NOT NULL,
                total_power_kw DOUBLE PRECISION NOT NULL,
                charge_point_count INT NOT NULL,
                connector_types JSON NOT NULL,
                type VARCHAR(16) NOT NULL,
                commissioned_at DATE DEFAULT NULL,
                imported_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_national_charging_station_external (external_id),
                INDEX idx_national_charging_station_coords (latitude, longitude),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('DROP TABLE national_charging_station');
        $this->addSql('DROP TABLE place_aggregate');
    }
}
