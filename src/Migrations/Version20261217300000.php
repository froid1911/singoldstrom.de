<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217300000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Charging stations';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('CREATE TABLE charging_station (id INT AUTO_INCREMENT NOT NULL, external_id VARCHAR(64) NOT NULL, operator VARCHAR(255) NOT NULL, street VARCHAR(255) NOT NULL, postal_code VARCHAR(10) NOT NULL, city VARCHAR(100) NOT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, total_power_kw DOUBLE PRECISION NOT NULL, charge_point_count INT NOT NULL, connector_types JSON NOT NULL, type VARCHAR(16) NOT NULL, commissioned_at DATE DEFAULT NULL, imported_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_B4D36FE59F75D7B0 (external_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE charging_station');
    }
}
