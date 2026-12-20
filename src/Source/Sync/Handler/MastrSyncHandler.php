<?php

declare(strict_types=1);

namespace App\Source\Sync\Handler;

use App\Import\GermanyAggregateImporter;
use App\Import\MastrImporter;
use App\Place\PlaceResolver;
use App\Source\Sync\SourceSyncContext;
use App\Source\Sync\SourceSyncHandler;
use App\Source\Sync\SourceSyncResult;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.source.sync')]
final readonly class MastrSyncHandler implements SourceSyncHandler
{
    public function __construct(
        private MastrImporter $importer,
        private GermanyAggregateImporter $germany,
        private PlaceResolver $places,
    ) {}

    #[Override]
    public function key(): string
    {
        return 'mastr';
    }

    #[Override]
    public function sync(SourceSyncContext $context): SourceSyncResult
    {
        $aggregate =
            'aggregate' === $context->option('mode') || null === $context->payload && null !== $context->rawBody;
        if ($aggregate) {
            $body = $context->rawBody ?? '';
            if ('' === $body) {
                return new SourceSyncResult(false, message: 'Body must be an NDJSON stream.');
            }
            $gzip = str_starts_with($body, "\x1f\x8b") || true === $context->option('gzip');
            $total = $context->option('total');
            $result = $this->germany->importRaw(
                $body,
                $gzip,
                (int) $context->option('chunk', 0),
                max(1, (int) $context->option('chunks', 1)),
                is_numeric($total) && (int) $total > 0 ? (int) $total : null,
            );

            return SourceSyncResult::fromArray($result);
        }
        if (null === $context->payload) {
            return new SourceSyncResult(false, message: 'Payload required for the place MaStR import.');
        }
        $run = $this->importer->import(
            $context->payload,
            $context->place ?? $this->places->defaultPlace(),
            true === $context->option('force'),
        );

        return SourceSyncResult::fromRun($run);
    }
}
