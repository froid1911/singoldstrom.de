<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\ImportStatus;
use App\Estimation\IrradianceUpdater;
use App\Place\PlaceResolver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:irradiance:fetch',
    description: 'Fetches irradiance from Open-Meteo and updates the generation estimate',
)]
final readonly class IrradianceFetchCommand
{
    public function __construct(
        private IrradianceUpdater $updater,
        private PlaceResolver $places,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Postal code of the place, default: default place')]
        string $plz = '',
    ): int {
        $plz = trim($plz);
        $place = '' === $plz ? $this->places->defaultPlace() : $this->places->findByPlz($plz);
        if (null === $place) {
            $io->error(sprintf('PLZ %s ist nicht bekannt.', $plz));

            return Command::INVALID;
        }
        $run = $this->updater->update($place);
        if (ImportStatus::Success !== $run->status) {
            $io->error((string) $run->message);

            return Command::FAILURE;
        }

        $io->success((string) $run->message);

        return Command::SUCCESS;
    }
}
