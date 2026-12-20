<?php

declare(strict_types=1);

namespace App\Command;

use App\Place\GeocodingFailed;
use App\Place\PlaceResolver;
use App\Source\Sync\SourceSyncRunner;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:source:sync', description: 'Runs the registered sync handler for one data source')]
final readonly class SourceSyncCommand
{
    public function __construct(
        private SourceSyncRunner $runner,
        private PlaceResolver $places,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Registered source key, e.g. irradiance, evShare, consumption or mastr')]
        string $source,
        #[Option(description: 'Postal code of the place, default: default place')]
        string $plz = '',
        #[Option(description: 'JSON or NDJSON file for push imports')]
        ?string $payloadFile = null,
        #[Option(description: 'Import scope for push imports (place, germany or aggregate)')]
        string $scope = 'place',
        #[Option(description: 'Force import (skips plausibility checks)')]
        bool $force = false,
        #[Option(description: 'Chunk index for chunked imports')]
        int $chunk = 0,
        #[Option(description: 'Chunk count for chunked imports')]
        int $chunks = 1,
        #[Option(description: 'Total row count for chunked imports')]
        ?int $total = null,
    ): int {
        $plz = trim($plz);
        if ('' !== $plz && 1 !== preg_match('/^\d{5}$/', $plz)) {
            $io->error('Option --plz must be a 5-digit German postal code.');

            return Command::FAILURE;
        }
        try {
            $place = '' === $plz ? $this->places->defaultPlace() : $this->places->findOrCreate($plz);
        } catch (GeocodingFailed $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        if (null === $place) {
            $io->error(sprintf('PLZ %s wurde nicht gefunden.', $plz));

            return Command::FAILURE;
        }
        $rawBody = null;
        $payload = null;
        if (null !== $payloadFile) {
            $rawBody = is_file($payloadFile) ? file_get_contents($payloadFile) : false;
            if (false === $rawBody) {
                $io->error(sprintf('Cannot read %s', $payloadFile));

                return Command::FAILURE;
            }
            $decoded = json_decode($rawBody, true);
            $payload = is_array($decoded) ? $decoded : null;
        }
        $result = $this->runner->sync($source, $place, $payload, $rawBody, [
            'scope' => $scope,
            'mode' => $scope,
            'force' => $force,
            'chunk' => $chunk,
            'chunks' => $chunks,
            'total' => $total,
        ]);
        if (!$result->success) {
            $io->error((string) ($result->message ?? 'sync failed'));

            return Command::FAILURE;
        }
        $io->success((string) ($result->message ?? sprintf('%d rows', $result->rowCount)));

        return Command::SUCCESS;
    }
}
