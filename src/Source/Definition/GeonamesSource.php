<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDescriptor;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class GeonamesSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'geonames',
            attribution: new SourceAttribution(
                name: 'GeoNames – Postleitzahlen Deutschland',
                publisher: 'GeoNames',
                url: 'https://www.geonames.org/',
                license: 'CC BY 4.0',
            ),
            priority: 30,
            capabilities: new SourceCapabilities(cadence: SourceCadence::Static),
        );
    }
}
