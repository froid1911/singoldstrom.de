<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Enum\ImportType;
use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceCatalogMeta;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class SatelliteSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'satellite',
            attribution: new SourceAttribution(
                name: 'Satellitendaten EUMETSAT LSA SAF',
                publisher: 'EUMETSAT, über Open-Meteo.com',
                url: 'https://lsa-saf.eumetsat.int',
                license: 'CC BY 4.0 (Open-Meteo)',
            ),
            priority: 60,
            catalog: new SourceCatalogMeta(importKey: ImportType::IRRADIANCE),
            capabilities: new SourceCapabilities(delivery: SourceDelivery::Cron, cadence: SourceCadence::Minutes15),
        );
    }
}
