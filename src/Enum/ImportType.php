<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Well-known import keys used by existing sources. The persistence layer stores plain strings, so a new source can
 * use any registry key without extending this class.
 */
final class ImportType
{
    public const string MASTR = 'mastr';
    public const string CHARGING = 'charging';
    public const string IRRADIANCE = 'irradiance';
    public const string EV_SHARE = 'ev-share';
    public const string WEATHER = 'weather';
    public const string REFERENCE_YEAR = 'reference-year';
    public const string HYDRO = 'hydro';
    public const string WIND = 'wind';
}
