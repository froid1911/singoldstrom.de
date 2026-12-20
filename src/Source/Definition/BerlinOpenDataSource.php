<?php

declare(strict_types=1);

namespace App\Source\Definition;

use App\Source\DataSource;
use App\Source\SourceDescriptor;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.data.source')]
final readonly class BerlinOpenDataSource implements DataSource
{
    #[Override]
    public function descriptor(): SourceDescriptor
    {
        return new SourceDescriptor(
            key: 'berlin-open-data',
            name: 'Berlin Open Data – Postleitzahlen und Bezirksgrenzen',
            publisher: 'Amt für Statistik Berlin-Brandenburg / GDI Berlin',
            url: 'https://daten.berlin.de',
            license: 'CC BY 3.0 DE',
            priority: 20,
        );
    }
}
