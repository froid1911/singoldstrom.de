<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Orientation buckets and generation estimates';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('CREATE TABLE generation_estimate (id INT AUTO_INCREMENT NOT NULL, timestamp DATETIME NOT NULL, estimated_kw DOUBLE PRECISION NOT NULL, irradiance_weighted DOUBLE PRECISION NOT NULL, source VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_generation_estimate_timestamp (timestamp), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE orientation_bucket (id INT AUTO_INCREMENT NOT NULL, azimuth_deg INT NOT NULL, tilt_deg INT NOT NULL, factor DOUBLE PRECISION NOT NULL, total_kwp DOUBLE PRECISION NOT NULL, unit_count INT NOT NULL, UNIQUE INDEX uniq_orientation_bucket_plane (azimuth_deg, tilt_deg, factor), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE generation_estimate');
        $this->addSql('DROP TABLE orientation_bucket');
    }
}
