<?php

declare(strict_types=1);

namespace App\Command;

use App\Consumption\BerlinConsumptionProvider;
use App\Consumption\KometConsumptionProvider;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Fetches Berlin WFS and UBA KomET into the local consumption cache, so the first visitor of a place does not wait
 * for the upstream requests. Intended for a daily/weekly cron or manual warmup.
 */
#[AsCommand(
    name: 'app:consumption:warm',
    description: 'Fetches the Berlin WFS and UBA KomET consumption datasets into the cache',
)]
final readonly class ConsumptionWarmCommand
{
    public function __construct(
        private BerlinConsumptionProvider $berlin,
        private KometConsumptionProvider $komet,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $berlin = $this->berlin->refresh();
        $komet = $this->komet->refresh();
        $io->definitionList(['Berlin WFS' => $berlin ? 'ok' : 'failed'], ['UBA KomET' => $komet ? 'ok' : 'failed']);

        return $berlin && $komet ? Command::SUCCESS : Command::FAILURE;
    }
}
