<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceCadence;
use App\Source\SourceCapabilities;
use App\Source\SourceDelivery;
use App\Source\SourceDescriptor;
use App\Source\SourceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class ConsumptionSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'consumption',
            name: 'Stromverbrauch',
            publisher: 'Kommunale und statistische Quellen',
            url: '',
            license: 'Quellenangabe je Datensatz',
            showInCatalog: false,
            capabilities: new SourceCapabilities(
                scope: SourceScope::Place,
                delivery: SourceDelivery::Cron,
                cadence: SourceCadence::Daily,
            ),
        );
    }
}
