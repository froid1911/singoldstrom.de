<?php

declare(strict_types=1);

namespace App\Source;

enum SourceFreshness: string
{
    case ImportDays = 'import-days';
    case CronMinutes = 'cron-minutes';
    case WeatherMinutes = 'weather-minutes';
}
