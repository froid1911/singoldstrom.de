<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\ImportStatus;
use App\Estimation\IrradianceUpdater;
use Symfony\Component\Console\Attribute\AsCommand;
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
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $run = $this->updater->update();
        if (ImportStatus::Success !== $run->status) {
            $io->error((string) $run->message);

            return Command::FAILURE;
        }

        $io->success((string) $run->message);

        return Command::SUCCESS;
    }
}
