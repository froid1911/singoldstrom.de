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
final readonly class GridSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'energy-charts-grid',
            attribution: new SourceAttribution(
                name: 'Netzfrequenz und Strommix Deutschland',
                publisher: 'Fraunhofer ISE, über Energy-Charts',
                url: 'https://www.energy-charts.info',
                license: 'CC BY 4.0',
            ),
            priority: 45,
            statusKeyOverride: 'powerMix',
            statusLabelOverride: 'Strommix Deutschland (Energy-Charts)',
            statusKind: SourceStatusKind::PowerMix,
            capabilities: new SourceCapabilities(delivery: SourceDelivery::Cron, cadence: SourceCadence::Minutes15),
        );
    }
}
