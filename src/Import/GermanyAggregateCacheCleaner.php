<?php

declare(strict_types=1);

namespace App\Import;

use Doctrine\DBAL\Connection;

/**
 * Drops the aggregate rows and cache materialised from them. Kept separate from the streaming importer so the
 * importer stays small and each chunk can clear stale caches at the right point.
 */
final class GermanyAggregateCacheCleaner
{
    public static function clearAggregates(Connection $connection): void
    {
        $connection->executeStatement('DELETE FROM place_aggregate');
        self::clearDerived($connection);
    }

    public static function clearDerived(Connection $connection): void
    {
        $connection->executeStatement('DELETE FROM region_aggregate');
        // Aggregate places materialise buckets from place_aggregate on demand. Drop those buckets and derived PV
        // rows so the next visit rebuilds them from the new snapshot; keep the default place and places with their
        // own imported PV units untouched.
        foreach (['orientation_bucket', 'generation_estimate', 'daily_generation'] as $table) {
            $connection->executeStatement(sprintf(
                'DELETE t FROM %s t '
                . 'INNER JOIN place p ON p.id = t.place_id '
                . 'LEFT JOIN pv_unit u ON u.place_id = p.id '
                . 'WHERE p.is_default = 0 AND u.id IS NULL',
                $table,
            ));
        }
    }
}
