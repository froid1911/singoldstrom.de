<?php

declare(strict_types=1);

namespace App\Import;

use App\Charging\ChargingStationRecord;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Replaces/extends the national charging station table in batches.
 */
final readonly class NationalChargingStore
{
    private const int BATCH = 500;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @param list<ChargingStationRecord> $records
     */
    public function insert(array $records, string $now, bool $replace = false): void
    {
        $this->entityManager
            ->getConnection()
            ->transactional(static function (Connection $connection) use ($records, $now, $replace): void {
                if ($replace) {
                    $connection->executeStatement('DELETE FROM national_charging_station');
                }
                foreach (array_chunk($records, self::BATCH) as $batch) {
                    $placeholders = [];
                    $params = [];
                    foreach ($batch as $record) {
                        $placeholders[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                        array_push(
                            $params,
                            $record->externalId,
                            $record->operator,
                            $record->street,
                            $record->postalCode,
                            $record->city,
                            $record->latitude,
                            $record->longitude,
                            $record->totalPowerKw,
                            $record->chargePointCount,
                            json_encode($record->connectorTypes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                            $record->type->value,
                            $record->commissionedAt?->format('Y-m-d'),
                            $now,
                        );
                    }
                    $sql =
                        'INSERT INTO national_charging_station (external_id, operator, street, postal_code, city, latitude, longitude,'
                        . ' total_power_kw, charge_point_count, connector_types, type, commissioned_at, imported_at)'
                        . ' VALUES '
                        . implode(', ', $placeholders)
                        . ' ON DUPLICATE KEY UPDATE operator = VALUES(operator), street = VALUES(street),'
                        . ' postal_code = VALUES(postal_code), city = VALUES(city), latitude = VALUES(latitude),'
                        . ' longitude = VALUES(longitude), total_power_kw = VALUES(total_power_kw),'
                        . ' charge_point_count = VALUES(charge_point_count), connector_types = VALUES(connector_types),'
                        . ' type = VALUES(type), commissioned_at = VALUES(commissioned_at), imported_at = VALUES(imported_at)';
                    $connection->executeStatement($sql, $params);
                }
            });
    }
}
