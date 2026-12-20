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
final readonly class WindSource implements DataSource
{
    public function __construct(
        #[Autowire('%app.wind.license%')]
        private string $license,
    ) {}

    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'wind',
            attribution: new SourceAttribution(
                name: 'Windgeschwindigkeit in 100 m (Open-Meteo, DWD ICON)',
                publisher: 'Open-Meteo.com / Deutscher Wetterdienst',
                url: 'https://open-meteo.com/en/docs/dwd-api',
                license: $this->license,
            ),
            priority: 65,
            statusLabelOverride: 'Windschätzung (Open-Meteo, DWD ICON)',
            importType: ImportType::WIND,
            statusKind: SourceStatusKind::Wind,
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Hourly,
            ),
        );
    }
}
