<?php

declare(strict_types=1);

namespace App\Source;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Registry of all tagged data sources. It owns deterministic ordering and exposes the projections needed by the
 * catalog, meta endpoint and status endpoint.
 */
final class SourceRegistry
{
    /** @var list<SourceDescriptor>|null */
    private ?array $descriptors = null;

    public function __construct(
        #[AutowireIterator('app.data.source')]
        private readonly iterable $taggedSources,
    ) {}

    /**
     * @return list<SourceDescriptor>
     */
    public function all(): array
    {
        if (null !== $this->descriptors) {
            return $this->descriptors;
        }
        $list = [];
        foreach ($this->taggedSources as $source) {
            if (!$source instanceof DataSource) {
                continue;
            }

            $list[] = $source->descriptor();
        }
        usort(
            $list,
            static fn(SourceDescriptor $a, SourceDescriptor $b): int => (
                [$b->priority, $a->key] <=> [$a->priority, $b->key]
            ),
        );
        $this->descriptors = $list;

        return $this->descriptors;
    }

    public function find(string $key): ?SourceDescriptor
    {
        foreach ($this->all() as $descriptor) {
            if ($descriptor->key === $key) {
                return $descriptor;
            }
        }

        return null;
    }

    /**
     * @return list<SourceDescriptor>
     */
    public function catalogSources(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn(SourceDescriptor $source): bool => $source->showInCatalog,
        ));
    }

    /**
     * @return list<SourceDescriptor>
     */
    public function statusSources(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn(SourceDescriptor $source): bool => null !== $source->statusKind,
        ));
    }

    /**
     * @return list<SourceDescriptor>
     */
    public function metaImports(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn(SourceDescriptor $source): bool => $source->metaImport && null !== $source->importType,
        ));
    }

    /**
     * @return list<SourceDescriptor>
     */
    public function healthSources(): array
    {
        $sources = array_values(array_filter(
            $this->all(),
            static fn(SourceDescriptor $source): bool => null !== $source->healthPolicy,
        ));
        usort(
            $sources,
            static fn(SourceDescriptor $a, SourceDescriptor $b): int => (
                [$b->healthPolicy->priority ?? 0, $a->key] <=> [$a->healthPolicy->priority ?? 0, $b->key]
            ),
        );

        return $sources;
    }
}
