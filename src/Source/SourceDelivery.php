<?php

declare(strict_types=1);

namespace App\Source;

enum SourceDelivery: string
{
    case Cron = 'cron';
    case ExternalAction = 'external-action';
    case OnDemand = 'on-demand';
}
