<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class PegelOnlineSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'pegelonline',
            attribution: new SourceAttribution(
                name: 'Pegel und Abfluss (PEGELONLINE)',
                publisher: 'Wasserstraßen- und Schifffahrtsverwaltung des Bundes / ITZBund',
                url: 'https://pegelonline.wsv.de',
                license: 'DL-DE-Zero-2.0',
            ),
            priority: 54,
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Hourly,
            ),
        );
    }
}
