<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Multi-place support: place table (PLZ, name, coordinates) and place_id on all data tables. Existing data belongs to
 * the default place (Schwabmünchen). Import runs of place-independent sources (KBA) keep place_id NULL.
 */
final class Version20261219900000 extends AbstractMigration
{
    private const string DEFAULT_PLACE = <<<'SQL'
        INSERT INTO place (id, plz, name, district, state, latitude, longitude, municipality_key, postal_codes, is_default, created_at)
        VALUES (1, '86830', 'Schwabmünchen', NULL, 'Bayern', 48.1789, 10.7578, '09772200', '["86830"]', 1, '2026-12-19 21:00:00')
        SQL;

    public function getDescription(): string
    {
        return 'Places (PLZ) with place-scoped data';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->addSql(<<<'SQL'
            CREATE TABLE place (
                id INT AUTO_INCREMENT NOT NULL,
                plz VARCHAR(5) NOT NULL,
                name VARCHAR(100) NOT NULL,
                district VARCHAR(100) DEFAULT NULL,
                state VARCHAR(100) DEFAULT NULL,
                latitude DOUBLE PRECISION NOT NULL,
                longitude DOUBLE PRECISION NOT NULL,
                municipality_key VARCHAR(12) DEFAULT NULL,
                postal_codes JSON NOT NULL,
                is_default TINYINT DEFAULT 0 NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE INDEX uniq_place_plz (plz),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(self::DEFAULT_PLACE);

        $this->addPlace('charging_station', 'INT', 'FK_B4D36FE5DA6A219', 'IDX_B4D36FE5DA6A219', 'DROP INDEX UNIQ_B4D36FE59F75D7B0 ON charging_station', 'uniq_charging_station_place_external', 'place_id, external_id', true);
        $this->addPlace('daily_generation', 'INT', 'FK_2EC59158DA6A219', 'IDX_2EC59158DA6A219', 'DROP INDEX uniq_daily_generation_day ON daily_generation', 'uniq_daily_generation_day', 'place_id, day', true);
        $this->addPlace('generation_estimate', 'INT', 'FK_EFCD8ABBDA6A219', 'IDX_EFCD8ABBDA6A219', 'DROP INDEX uniq_generation_estimate_timestamp ON generation_estimate', 'uniq_generation_estimate_timestamp', 'place_id, timestamp', true);
        $this->addPlace('grid_signal', 'INT', 'FK_54E65344DA6A219', 'IDX_54E65344DA6A219', 'DROP INDEX uniq_grid_signal_timestamp ON grid_signal', 'uniq_grid_signal_timestamp', 'place_id, timestamp', true);
        $this->addPlace('hydro_unit', 'INT', 'FK_ECF200E5DA6A219', 'IDX_ECF200E5DA6A219', 'DROP INDEX uniq_hydro_unit_mastr_number ON hydro_unit', 'uniq_hydro_unit_place_mastr', 'place_id, mastr_number', true);
        $this->addPlace('import_run', 'INT', 'FK_C41B0440DA6A219', 'IDX_C41B0440DA6A219', null, null, null, false);
        $this->addPlace('market_day', 'INT', 'FK_36ABCB33DA6A219', 'IDX_36ABCB33DA6A219', 'DROP INDEX uniq_market_day_date ON market_day', 'uniq_market_day_date', 'place_id, date', true);
        $this->addPlace('orientation_bucket', 'INT', 'FK_7B8A9540DA6A219', 'IDX_7B8A9540DA6A219', 'DROP INDEX uniq_orientation_bucket_plane ON orientation_bucket', 'uniq_orientation_bucket_plane', 'place_id, azimuth_deg, tilt_deg, factor', true);
        $this->addPlace('pv_unit', 'INT', 'FK_EBC36ADCDA6A219', 'IDX_EBC36ADCDA6A219', 'DROP INDEX UNIQ_EBC36ADCF0F9FF77 ON pv_unit', 'uniq_pv_unit_place_mastr', 'place_id, mastr_number', true);
        $this->addPlace('storage_unit', 'INT', 'FK_D596C746DA6A219', 'IDX_D596C746DA6A219', 'DROP INDEX UNIQ_D596C746F0F9FF77 ON storage_unit', 'uniq_storage_unit_place_mastr', 'place_id, mastr_number', true);
        $this->addPlace('weather_hour', 'INT', 'FK_EE9D8B37DA6A219', 'IDX_EE9D8B37DA6A219', 'DROP INDEX uniq_weather_hour_hour ON weather_hour', 'uniq_weather_hour_hour', 'place_id, hour', true);

        $this->addSql("UPDATE import_run SET place_id = 1 WHERE type <> 'ev-share'");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migrations are written for MariaDB.');

        $this->dropPlace('charging_station', 'FK_B4D36FE5DA6A219', 'IDX_B4D36FE5DA6A219', 'uniq_charging_station_place_external', 'CREATE UNIQUE INDEX UNIQ_B4D36FE59F75D7B0 ON charging_station (external_id)');
        $this->dropPlace('daily_generation', 'FK_2EC59158DA6A219', 'IDX_2EC59158DA6A219', 'uniq_daily_generation_day', 'CREATE UNIQUE INDEX uniq_daily_generation_day ON daily_generation (day)');
        $this->dropPlace('generation_estimate', 'FK_EFCD8ABBDA6A219', 'IDX_EFCD8ABBDA6A219', 'uniq_generation_estimate_timestamp', 'CREATE UNIQUE INDEX uniq_generation_estimate_timestamp ON generation_estimate (timestamp)');
        $this->dropPlace('grid_signal', 'FK_54E65344DA6A219', 'IDX_54E65344DA6A219', 'uniq_grid_signal_timestamp', 'CREATE UNIQUE INDEX uniq_grid_signal_timestamp ON grid_signal (timestamp)');
        $this->dropPlace('hydro_unit', 'FK_ECF200E5DA6A219', 'IDX_ECF200E5DA6A219', 'uniq_hydro_unit_place_mastr', 'CREATE UNIQUE INDEX uniq_hydro_unit_mastr_number ON hydro_unit (mastr_number)');
        $this->addSql('ALTER TABLE import_run DROP FOREIGN KEY FK_C41B0440DA6A219');
        $this->addSql('DROP INDEX IDX_C41B0440DA6A219 ON import_run');
        $this->addSql('ALTER TABLE import_run DROP place_id');
        $this->dropPlace('market_day', 'FK_36ABCB33DA6A219', 'IDX_36ABCB33DA6A219', 'uniq_market_day_date', 'CREATE UNIQUE INDEX uniq_market_day_date ON market_day (date)');
        $this->dropPlace('orientation_bucket', 'FK_7B8A9540DA6A219', 'IDX_7B8A9540DA6A219', 'uniq_orientation_bucket_plane', 'CREATE UNIQUE INDEX uniq_orientation_bucket_plane ON orientation_bucket (azimuth_deg, tilt_deg, factor)');
        $this->dropPlace('pv_unit', 'FK_EBC36ADCDA6A219', 'IDX_EBC36ADCDA6A219', 'uniq_pv_unit_place_mastr', 'CREATE UNIQUE INDEX UNIQ_EBC36ADCF0F9FF77 ON pv_unit (mastr_number)');
        $this->dropPlace('storage_unit', 'FK_D596C746DA6A219', 'IDX_D596C746DA6A219', 'uniq_storage_unit_place_mastr', 'CREATE UNIQUE INDEX UNIQ_D596C746F0F9FF77 ON storage_unit (mastr_number)');
        $this->dropPlace('weather_hour', 'FK_EE9D8B37DA6A219', 'IDX_EE9D8B37DA6A219', 'uniq_weather_hour_hour', 'CREATE UNIQUE INDEX uniq_weather_hour_hour ON weather_hour (hour)');
        $this->addSql('DROP TABLE place');
    }

    /**
     * @param bool $notNull false for import_run (place_id stays nullable for place-independent sources)
     */
    private function addPlace(
        string $table,
        string $type,
        string $foreignKey,
        string $index,
        ?string $dropOldIndex,
        ?string $uniqueIndex,
        ?string $uniqueColumns,
        bool $notNull,
    ): void {
        if (null !== $dropOldIndex) {
            $this->addSql($dropOldIndex);
        }
        // Two steps with a backfill: existing rows belong to the default place
        $this->addSql(sprintf('ALTER TABLE %s ADD place_id %s DEFAULT NULL', $table, $type));
        $this->addSql(sprintf('UPDATE %s SET place_id = 1 WHERE place_id IS NULL', $table));
        if ($notNull) {
            $this->addSql(sprintf('ALTER TABLE %s MODIFY place_id %s NOT NULL', $table, $type));
        }
        $this->addSql(sprintf(
            'ALTER TABLE %s ADD CONSTRAINT %s FOREIGN KEY (place_id) REFERENCES place (id) ON DELETE CASCADE',
            $table,
            $foreignKey,
        ));
        $this->addSql(sprintf('CREATE INDEX %s ON %s (place_id)', $index, $table));
        if (null !== $uniqueIndex && null !== $uniqueColumns) {
            $this->addSql(sprintf('CREATE UNIQUE INDEX %s ON %s (%s)', $uniqueIndex, $table, $uniqueColumns));
        }
    }

    private function dropPlace(string $table, string $foreignKey, string $index, string $uniqueIndex, string $oldUnique): void
    {
        $this->addSql(sprintf('ALTER TABLE %s DROP FOREIGN KEY %s', $table, $foreignKey));
        $this->addSql(sprintf('DROP INDEX %s ON %s', $uniqueIndex, $table));
        $this->addSql(sprintf('DROP INDEX %s ON %s', $index, $table));
        $this->addSql(sprintf('ALTER TABLE %s DROP place_id', $table));
        $this->addSql($oldUnique);
    }
}
