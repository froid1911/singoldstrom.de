<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Place;
use DateTimeImmutable;

/**
 * Detached Place entity for unit tests that need one without a database.
 */
final class TestPlace
{
    public static function default(): Place
    {
        return new Place(
            '86830',
            'Schwabmünchen',
            48.1789,
            10.7578,
            new DateTimeImmutable('2026-12-19 12:00:00 UTC'),
            state: 'Bayern',
            municipalityKey: '09772200',
            postalCodes: ['86830'],
            isDefault: true,
        );
    }

    public static function berlin(): Place
    {
        return new Place(
            '10317',
            'Berlin',
            52.4979352,
            13.4907325,
            new DateTimeImmutable('2026-12-19 12:00:00 UTC'),
            district: 'Lichtenberg',
            state: 'Berlin',
            municipalityKey: null,
            postalCodes: ['10317'],
        );
    }
}
