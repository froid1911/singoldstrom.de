<?php

declare(strict_types=1);

namespace App\Command;

use App\Import\MastrImporter;
use App\Place\GeocodingFailed;
use App\Place\PlaceResolver;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mastr:import',
    description: 'Imports mastr-schwabmuenchen.json into the database (local alternative to the import endpoint)',
)]
final readonly class MastrImportCommand
{
    public function __construct(
        private MastrImporter $importer,
        private PlaceResolver $places,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'JSON file written by app:mastr:extract')]
        string $file,
        #[Option(description: 'Skip the plausibility check')]
        bool $force = false,
        #[Option(description: 'Postal code of the place (default: the default place)')]
        string $plz = '',
    ): int {
        $content = is_file($file) ? file_get_contents($file) : false;
        $payload = false === $content ? null : json_decode($content, true);
        if (!is_array($payload)) {
            $io->error(sprintf('Cannot read JSON from %s', $file));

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

        $run = $this->importer->import($payload, $place, $force);
        if (!MastrImporter::isSuccess($run)) {
            $io->error((string) $run->message);

            return Command::FAILURE;
        }

        $io->success((string) $run->message);

        return Command::SUCCESS;
    }
}
