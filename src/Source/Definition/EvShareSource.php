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
use App\Source\SourceHealthKind;
use App\Source\SourceHealthPolicy;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class EvShareSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'evShare',
            attribution: new SourceAttribution(
                name: 'Pkw mit Elektroantrieb (Gemeinden)',
                publisher: 'Kraftfahrt-Bundesamt',
                url: 'https://www.kba.de',
                license: 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
            ),
            priority: 40,
            catalogKeyOverride: 'kba',
            statusLabelOverride: 'E-Auto-Anteil (Kraftfahrt-Bundesamt)',
            importType: ImportType::EV_SHARE,
            statusKind: SourceStatusKind::EvShare,
            metaImport: true,
            catalog: new SourceCatalogMeta(importKey: ImportType::EV_SHARE),
            capabilities: new SourceCapabilities(delivery: SourceDelivery::Cron, cadence: SourceCadence::Quarterly),
            healthPolicy: new SourceHealthPolicy('E-Auto-Daten', SourceHealthKind::EvShare, priority: 60),
        );
    }
}
