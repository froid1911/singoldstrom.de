<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Enum\ImportType;
use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceFreshness;
use App\Source\SourceImportPolicy;
use App\Source\SourceScope;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class WeatherSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'weather',
            attribution: new SourceAttribution(
                name: 'Temperatur (Open-Meteo)',
                publisher: 'Open-Meteo.com',
                url: 'https://open-meteo.com',
                license: 'CC BY 4.0',
            ),
            priority: 70,
            showInCatalog: false,
            importType: ImportType::Weather,
            statusKind: SourceStatusKind::Import,
            importPolicy: new SourceImportPolicy(SourceFreshness::WeatherMinutes, failureIsRed: false),
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Hourly,
            ),
        );
    }
}
