<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class GridForecastSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'gridForecast',
            attribution: new SourceAttribution(
                name: 'Solar- und Lastprognose Deutschland',
                publisher: 'Fraunhofer ISE, über Energy-Charts',
                url: 'https://www.energy-charts.info',
                license: 'CC BY 4.0',
            ),
            priority: 44,
            showInCatalog: false,
            statusLabelOverride: 'Prognose Deutschland (Energy-Charts)',
            statusKind: SourceStatusKind::GridForecast,
            capabilities: new SourceCapabilities(delivery: SourceDelivery::Cron, cadence: SourceCadence::Minutes15),
        );
    }
}
