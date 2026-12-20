<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceDescriptor;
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
            name: 'Börsenstrompreise und Erneuerbaren-Anteil',
            publisher: 'Bundesnetzagentur | SMARD.de und Fraunhofer ISE, über Energy-Charts',
            url: 'https://www.energy-charts.info',
            license: 'CC BY 4.0',
            priority: 50,
            statusKeyOverride: 'prices',
            statusLabelOverride: 'Strompreise und Erneuerbaren-Anteil (Energy-Charts)',
            statusKind: SourceStatusKind::Prices,
        );
    }
}
