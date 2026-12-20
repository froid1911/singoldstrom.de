<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class GlofasSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'glofas',
            attribution: new SourceAttribution(
                name: 'Abflussmodell GloFAS (Open-Meteo Flood API)',
                publisher: 'GloFAS / Copernicus EMS, über Open-Meteo.com',
                url: 'https://open-meteo.com/en/docs/flood-api',
                license: 'Copernicus / Open-Meteo (Quellenangabe)',
            ),
            priority: 53,
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Daily,
            ),
        );
    }
}
