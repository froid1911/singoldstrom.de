<?php

declare(strict_types=1);

namespace App\Source\Sync;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Maps registered sync handlers by source key. This is the common execution interface for all source families,
 * including the refreshable consumption sources.
 */
final class SourceSyncRegistry
{
    /** @var array<string, SourceSyncHandler>|null */
    private ?array $handlers = null;

    public function __construct(
        #[AutowireIterator('app.source.sync')]
        private readonly iterable $taggedHandlers,
    ) {}

    public function handler(string $key): ?SourceSyncHandler
    {
        return $this->handlers()[$key] ?? null;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->handlers());
    }

    /**
     * @return array<string, SourceSyncHandler>
     */
    private function handlers(): array
    {
        if (null !== $this->handlers) {
            return $this->handlers;
        }
        $handlers = [];
        foreach ($this->taggedHandlers as $handler) {
            if (!$handler instanceof SourceSyncHandler) {
                continue;
            }

            $handlers[$handler->key()] = $handler;
        }
        ksort($handlers);
        $this->handlers = $handlers;

        return $this->handlers;
    }
}
