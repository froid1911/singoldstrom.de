<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Enum\ImportType;
use App\Source\DataSource;
use App\Source\SourceDescriptor;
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
            name: 'Pkw mit Elektroantrieb (Gemeinden)',
            publisher: 'Kraftfahrt-Bundesamt',
            url: 'https://www.kba.de',
            license: 'Datenlizenz Deutschland – Namensnennung – Version 2.0',
            priority: 40,
            catalogKeyOverride: 'kba',
            statusLabelOverride: 'E-Auto-Anteil (Kraftfahrt-Bundesamt)',
            importType: ImportType::EvShare,
            statusKind: SourceStatusKind::EvShare,
            metaImport: true,
        );
    }
}
