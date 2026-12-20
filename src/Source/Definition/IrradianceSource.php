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
use App\Source\SourceScope;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class IrradianceSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'irradiance',
            attribution: new SourceAttribution(
                name: 'Open-Meteo',
                publisher: 'Open-Meteo.com',
                url: 'https://open-meteo.com',
                license: 'CC BY 4.0',
            ),
            priority: 80,
            catalogKeyOverride: 'open-meteo',
            statusLabelOverride: 'Einstrahlung (Open-Meteo)',
            importType: ImportType::IRRADIANCE,
            statusKind: SourceStatusKind::Import,
            importPolicy: new SourceImportPolicy(SourceFreshness::CronMinutes, failureIsRed: false),
            metaImport: true,
            metaImportPlace: true,
            catalog: new SourceCatalogMeta(
                importKey: ImportType::IRRADIANCE,
                dataStatusLabel: 'Einstrahlung',
                dataStatusFormat: SourceDataStatusFormat::DateTime,
            ),
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Minutes15,
            ),
            healthPolicy: new SourceHealthPolicy('Einstrahlung', SourceHealthKind::Irradiance, priority: 100),
        );
    }
}
