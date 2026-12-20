<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Enum\ImportType;
use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceScope;
use App\Source\SourceStatusKind;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AutoconfigureTag('app.data.source')]
final readonly class HydroSource implements DataSource
{
    public function __construct(
        #[Autowire('%app.hydro.license%')]
        private string $license,
    ) {}

    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'hnd',
            attribution: new SourceAttribution(
                name: 'Abfluss an Wertach und Singold (Pegel Türkheim und Langerringen)',
                publisher: 'Bayerisches Landesamt für Umwelt',
                url: 'https://www.hnd.bayern.de',
                license: $this->license,
            ),
            priority: 55,
            statusKeyOverride: 'hydro',
            statusLabelOverride: 'Abfluss (HND Bayern)',
            importType: ImportType::HYDRO,
            statusKind: SourceStatusKind::Hydro,
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Hourly,
            ),
        );
    }
}
