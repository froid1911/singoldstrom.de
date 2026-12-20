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
final readonly class ReferenceYearSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'referenceYear',
            attribution: new SourceAttribution(
                name: 'Referenzjahr für den Jahresrückblick (Open-Meteo-Archiv)',
                publisher: 'Open-Meteo.com',
                url: 'https://open-meteo.com',
                license: 'CC BY 4.0',
            ),
            priority: 10,
            showInCatalog: false,
            statusKind: SourceStatusKind::ReferenceYear,
            capabilities: new SourceCapabilities(delivery: SourceDelivery::Cron, cadence: SourceCadence::AdHoc),
        );
    }
}
