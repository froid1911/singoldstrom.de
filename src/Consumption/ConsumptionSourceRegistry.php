<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Registry of all tagged consumption sources. It owns source ordering and applicability; consumers never need to
 * know concrete provider classes or city names. Sources stay lazy until the first lookup.
 */
final class ConsumptionSourceRegistry
{
    /** @var list<ConsumptionSource>|null */
    private ?array $sources = null;

    public function __construct(
        #[AutowireIterator('app.consumption.source')]
        private readonly iterable $taggedSources,
    ) {}

    /**
     * @return list<ConsumptionSource>
     */
    public function forPlace(Place $place): array
    {
        return array_values(array_filter($this->sources(), static fn(ConsumptionSource $source): bool => $source
            ->descriptor()
            ->scope->matches($place)));
    }

    /**
     * @return list<RefreshableConsumptionSource>
     */
    public function warmable(): array
    {
        $refreshable = [];
        foreach ($this->sources() as $source) {
            if (!$source instanceof RefreshableConsumptionSource) {
                continue;
            }

            $refreshable[] = $source;
        }

        return $refreshable;
    }

    public function descriptor(string $key): ?ConsumptionSourceDescriptor
    {
        foreach ($this->sources() as $source) {
            $descriptor = $source->descriptor();
            if ($descriptor->key === $key) {
                return $descriptor;
            }
        }

        return null;
    }

    /**
     * @return list<ConsumptionSource>
     */
    private function sources(): array
    {
        if (null !== $this->sources) {
            return $this->sources;
        }
        $list = [];
        foreach ($this->taggedSources as $source) {
            if (!$source instanceof ConsumptionSource) {
                continue;
            }

            $list[] = $source;
        }
        usort(
            $list,
            static fn(ConsumptionSource $a, ConsumptionSource $b): int => (
                $b->descriptor()->priority <=> $a->descriptor()->priority
            ),
        );
        $this->sources = $list;

        return $this->sources;
    }
}
