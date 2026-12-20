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
use App\Source\SourceFreshness;
use App\Source\SourceHealthKind;
use App\Source\SourceHealthPolicy;
use App\Source\SourceImportPolicy;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class ChargingSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'charging',
            attribution: new SourceAttribution(
                name: 'Ladesäulenregister',
                publisher: 'Bundesnetzagentur',
                url: 'https://www.bundesnetzagentur.de/ladesaeulenregister',
                license: 'CC BY 4.0',
            ),
            priority: 90,
            statusLabelOverride: 'Ladesäulen (Ladesäulenregister)',
            importType: ImportType::CHARGING,
            statusKind: SourceStatusKind::Import,
            importPolicy: new SourceImportPolicy(
                SourceFreshness::ImportDays,
                failureIsRed: true,
                nationwideFallback: true,
                nationwideFirst: true,
            ),
            metaImport: true,
            metaImportPlace: true,
            metaImportPlaceFallback: true,
            catalog: new SourceCatalogMeta(importKey: ImportType::CHARGING, modified: true),
            capabilities: new SourceCapabilities(
                delivery: SourceDelivery::ExternalAction,
                cadence: SourceCadence::Weekly,
            ),
            healthPolicy: new SourceHealthPolicy(
                'Ladesäulendaten',
                SourceHealthKind::Import,
                placeScoped: true,
                priority: 70,
            ),
        );
    }
}
