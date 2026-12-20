<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Enum\ImportType;
use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceCatalogMeta;
use App\Source\SourceDataStatusFormat;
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
final readonly class MastrSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'mastr',
            attribution: new SourceAttribution(
                name: 'Marktstammdatenregister',
                publisher: 'Bundesnetzagentur',
                url: 'https://www.marktstammdatenregister.de',
                license: 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
            ),
            priority: 100,
            statusLabelOverride: 'Anlagen (Marktstammdatenregister)',
            importType: ImportType::MASTR,
            statusKind: SourceStatusKind::Import,
            importPolicy: new SourceImportPolicy(
                SourceFreshness::ImportDays,
                failureIsRed: true,
                nationwideFallback: true,
            ),
            metaImport: true,
            metaImportPlace: true,
            metaImportPlaceFallback: true,
            catalog: new SourceCatalogMeta(
                importKey: ImportType::MASTR,
                modified: true,
                dataStatusLabel: 'Anlagen',
                dataStatusFormat: SourceDataStatusFormat::Date,
            ),
            capabilities: new SourceCapabilities(
                delivery: SourceDelivery::ExternalAction,
                cadence: SourceCadence::Weekly,
            ),
            healthPolicy: new SourceHealthPolicy(
                'Anlagendaten',
                SourceHealthKind::Import,
                placeScoped: true,
                priority: 80,
            ),
        );
    }
}
