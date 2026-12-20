<?php

declare(strict_types=1);

namespace App\Tests\Unit\Source;

use App\Enum\ImportType;
use App\Source\DataSource;
use App\Source\SourceAttribution;
use App\Source\SourceCatalogMeta;
use App\Source\SourceDataStatusFormat;
use App\Source\SourceDescriptor;
use App\Source\SourceFreshness;
use App\Source\SourceImportPolicy;
use App\Source\SourceRegistry;
use App\Source\SourceStatusKind;
use Override;
use PHPUnit\Framework\TestCase;

final class SourceRegistryTest extends TestCase
{
    public function testProjectsCatalogStatusAndMetaImportsFromTaggedDescriptors(): void
    {
        $registry = new SourceRegistry([
            self::source(new SourceDescriptor(
                key: 'catalog-only',
                attribution: new SourceAttribution(
                    name: 'Catalog',
                    publisher: 'Publisher',
                    url: 'https://example.test/catalog',
                    license: 'CC BY 4.0',
                ),
                priority: 10,
            )),
            self::source(new SourceDescriptor(
                key: 'imported',
                attribution: new SourceAttribution(
                    name: 'Import',
                    publisher: 'Publisher',
                    url: 'https://example.test/import',
                    license: 'CC BY 4.0',
                ),
                priority: 30,
                statusLabelOverride: 'Import status',
                importType: ImportType::MASTR,
                statusKind: SourceStatusKind::Import,
                importPolicy: new SourceImportPolicy(SourceFreshness::ImportDays),
                metaImport: true,
                metaImportPlace: true,
                metaImportPlaceFallback: true,
                catalog: new SourceCatalogMeta(
                    importKey: ImportType::MASTR,
                    modified: true,
                    dataStatusLabel: 'Import',
                    dataStatusFormat: SourceDataStatusFormat::Date,
                ),
            )),
            self::source(new SourceDescriptor(
                key: 'hidden',
                attribution: new SourceAttribution(
                    name: 'Hidden',
                    publisher: 'Publisher',
                    url: 'https://example.test/hidden',
                    license: 'CC BY 4.0',
                ),
                priority: 20,
                showInCatalog: false,
                statusKeyOverride: 'hidden-status',
                statusKind: SourceStatusKind::Prices,
            )),
        ]);

        static::assertSame(['imported', 'hidden', 'catalog-only'], array_column($registry->all(), 'key'));
        static::assertSame(['imported', 'catalog-only'], array_column($registry->catalogSources(), 'key'));
        static::assertSame(['imported', 'hidden'], array_column($registry->statusSources(), 'key'));
        static::assertSame(['imported'], array_column($registry->metaImports(), 'key'));
        static::assertSame('Import status', $registry->statusSources()[0]->statusLabel());
        static::assertSame('hidden-status', $registry->statusSources()[1]->statusKey());
        static::assertSame(
            [
                'key' => 'imported',
                'name' => 'Import',
                'publisher' => 'Publisher',
                'url' => 'https://example.test/import',
                'license' => 'CC BY 4.0',
                'importKey' => 'mastr',
                'modified' => true,
                'dataStatusLabel' => 'Import',
                'dataStatusFormat' => 'date',
            ],
            $registry->find('imported')?->catalogEntry(),
        );
    }

    public function testUnknownSourceReturnsNull(): void
    {
        $registry = new SourceRegistry([]);

        static::assertNull($registry->find('missing'));
        static::assertSame([], $registry->all());
    }

    private static function source(SourceDescriptor $descriptor): DataSource
    {
        return new readonly class($descriptor) implements DataSource {
            public function __construct(
                private SourceDescriptor $descriptor,
            ) {}

            #[Override]
            public function descriptor(): SourceDescriptor
            {
                return $this->descriptor;
            }
        };
    }
}
