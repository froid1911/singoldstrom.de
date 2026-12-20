<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Well-known import keys used by existing sources. The persistence layer stores plain strings, so a new source can
 * use any registry key without extending this class.
 */
final class ImportType
{
    public const string Mastr = 'mastr';
    public const string Charging = 'charging';
    public const string Irradiance = 'irradiance';
    public const string EvShare = 'ev-share';
    public const string Weather = 'weather';
    public const string ReferenceYear = 'reference-year';
}
