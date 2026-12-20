<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceHealthKind;
use App\Source\SourceHealthPolicy;
use App\Source\SourceScope;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class EnergyChartsSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'energy-charts',
            attribution: new SourceAttribution(
                name: 'Börsenstrompreise und Erneuerbaren-Anteil',
                publisher: 'Bundesnetzagentur | SMARD.de und Fraunhofer ISE, über Energy-Charts',
                url: 'https://www.energy-charts.info',
                license: 'CC BY 4.0',
            ),
            priority: 50,
            statusKeyOverride: 'prices',
            statusLabelOverride: 'Strompreise und Erneuerbaren-Anteil (Energy-Charts)',
            statusKind: SourceStatusKind::Prices,
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Hourly,
            ),
            healthPolicy: new SourceHealthPolicy('Strompreise', SourceHealthKind::Prices, priority: 90),
        );
    }
}
