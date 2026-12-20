<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220410000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Generation units belong to one place';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('ALTER TABLE generation_unit DROP INDEX uniq_generation_unit_mastr_number, ADD place_id INT DEFAULT NULL');
        $this->addSql('UPDATE generation_unit SET place_id = (SELECT id FROM place WHERE is_default = 1 ORDER BY id LIMIT 1) WHERE place_id IS NULL');
        $this->addSql('DELETE FROM generation_unit WHERE place_id IS NULL');
        $this->addSql('ALTER TABLE generation_unit MODIFY place_id INT NOT NULL');
        $this->addSql('ALTER TABLE generation_unit ADD UNIQUE INDEX uniq_generation_unit_place_mastr (place_id, mastr_number), ADD CONSTRAINT FK_9B7A5C1D6E9C8F0D FOREIGN KEY (place_id) REFERENCES place (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE generation_unit DROP FOREIGN KEY FK_9B7A5C1D6E9C8F0D');
        $this->addSql('ALTER TABLE generation_unit DROP INDEX uniq_generation_unit_place_mastr, DROP place_id, ADD UNIQUE INDEX uniq_generation_unit_mastr_number (mastr_number)');
    }
}
