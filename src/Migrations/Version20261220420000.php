<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220420000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add wind forecast hours';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('CREATE TABLE wind_hour (id INT AUTO_INCREMENT NOT NULL, place_id INT NOT NULL, hour DATETIME NOT NULL, speed_ms DOUBLE PRECISION NOT NULL, source VARCHAR(8) NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_wind_hour_place_hour (place_id, hour), INDEX IDX_1E9AED9EDA6A219 (place_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE wind_hour ADD CONSTRAINT FK_WIND_HOUR_PLACE FOREIGN KEY (place_id) REFERENCES place (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE wind_hour DROP FOREIGN KEY FK_WIND_HOUR_PLACE');
        $this->addSql('DROP TABLE wind_hour');
    }
}
