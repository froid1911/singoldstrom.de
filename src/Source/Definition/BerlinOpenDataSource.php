<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDescriptor;
use App\Source\SourceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class BerlinOpenDataSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'berlin-open-data',
            attribution: new SourceAttribution(
                name: 'Berlin Open Data – Postleitzahlen und Bezirksgrenzen',
                publisher: 'Amt für Statistik Berlin-Brandenburg / GDI Berlin',
                url: 'https://daten.berlin.de',
                license: 'CC BY 3.0 DE',
            ),
            priority: 20,
            capabilities: new SourceCapabilities(scope: SourceScope::Regional, cadence: SourceCadence::Static),
        );
    }
}
