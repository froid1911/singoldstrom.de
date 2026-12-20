<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Canonical place identity: region keys are separate from postal codes, states have stable codes.
 */
final class Version20261220010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add canonical region_key and state_code columns to place';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('ALTER TABLE place ADD region_key VARCHAR(64) DEFAULT NULL, ADD state_code VARCHAR(2) DEFAULT NULL');
        $this->addSql("UPDATE place SET region_key = plz WHERE kind <> 'plz'");
        $this->addSql(<<<'SQL'
            UPDATE place SET state_code = CASE state
                WHEN 'Schleswig-Holstein' THEN '01'
                WHEN 'Hamburg' THEN '02'
                WHEN 'Niedersachsen' THEN '03'
                WHEN 'Bremen' THEN '04'
                WHEN 'Nordrhein-Westfalen' THEN '05'
                WHEN 'Hessen' THEN '06'
                WHEN 'Rheinland-Pfalz' THEN '07'
                WHEN 'Baden-Württemberg' THEN '08'
                WHEN 'Bayern' THEN '09'
                WHEN 'Saarland' THEN '10'
                WHEN 'Berlin' THEN '11'
                WHEN 'Brandenburg' THEN '12'
                WHEN 'Mecklenburg-Vorpommern' THEN '13'
                WHEN 'Sachsen' THEN '14'
                WHEN 'Sachsen-Anhalt' THEN '15'
                WHEN 'Thüringen' THEN '16'
                ELSE NULL
            END
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_741D53CDFADD4040 ON place (region_key)');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql('DROP INDEX UNIQ_741D53CDFADD4040 ON place');
        $this->addSql('ALTER TABLE place DROP region_key, DROP state_code');
    }
}
