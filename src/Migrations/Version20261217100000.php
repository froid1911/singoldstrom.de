<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'PV units, storage units and import runs';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('CREATE TABLE import_run (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(16) NOT NULL, started_at DATETIME NOT NULL, finished_at DATETIME DEFAULT NULL, status VARCHAR(16) NOT NULL, row_count INT NOT NULL, message LONGTEXT DEFAULT NULL, INDEX idx_import_run_type_started (type, started_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pv_unit (id INT AUTO_INCREMENT NOT NULL, mastr_number VARCHAR(20) NOT NULL, gross_kwp DOUBLE PRECISION NOT NULL, net_kw DOUBLE PRECISION NOT NULL, commissioned_at DATE DEFAULT NULL, decommissioned_at DATE DEFAULT NULL, status VARCHAR(32) NOT NULL, location VARCHAR(16) NOT NULL, orientation VARCHAR(16) NOT NULL, tilt VARCHAR(16) NOT NULL, pv_usage VARCHAR(16) NOT NULL, postal_code VARCHAR(10) NOT NULL, city VARCHAR(100) NOT NULL, district VARCHAR(100) DEFAULT NULL, municipality_key VARCHAR(12) NOT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, imported_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_EBC36ADCF0F9FF77 (mastr_number), INDEX idx_pv_unit_status (status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE storage_unit (id INT AUTO_INCREMENT NOT NULL, mastr_number VARCHAR(20) NOT NULL, usable_kwh DOUBLE PRECISION NOT NULL, power_kw DOUBLE PRECISION NOT NULL, commissioned_at DATE DEFAULT NULL, decommissioned_at DATE DEFAULT NULL, status VARCHAR(32) NOT NULL, postal_code VARCHAR(10) NOT NULL, city VARCHAR(100) NOT NULL, district VARCHAR(100) DEFAULT NULL, linked_pv_unit_number VARCHAR(20) DEFAULT NULL, imported_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_D596C746F0F9FF77 (mastr_number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE storage_unit');
        $this->addSql('DROP TABLE pv_unit');
        $this->addSql('DROP TABLE import_run');
    }
}
