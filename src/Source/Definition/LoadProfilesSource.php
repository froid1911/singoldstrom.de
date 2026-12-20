<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceCatalogMeta;
use App\Source\SourceDescriptor;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class LoadProfilesSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'load-profiles',
            attribution: new SourceAttribution(
                name: 'Standardlastprofile Strom 2025 (H25, G25)',
                publisher: 'BDEW',
                url: 'https://www.bdew.de/energie/standardlastprofile-strom/',
                license: 'Nutzung freigegeben',
            ),
            priority: 5,
            showInCatalog: false,
            catalog: new SourceCatalogMeta(inFooter: false),
            capabilities: new SourceCapabilities(cadence: SourceCadence::Static),
        );
    }
}
