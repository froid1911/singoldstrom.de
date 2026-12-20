<?php

declare(strict_types=1);

namespace App\Command;

use App\Consumption\ConsumptionSourceRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Fetches Berlin WFS and UBA KomET into the local consumption cache, so the first visitor of a place does not wait
 * for the upstream requests. Intended for a daily/weekly cron or manual warmup.
 */
#[AsCommand(name: 'app:consumption:warm', description: 'Fetches all refreshable consumption datasets into the cache')]
final readonly class ConsumptionWarmCommand
{
    public function __construct(
        private ConsumptionSourceRegistry $sources,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $ok = true;
        $rows = [];
        foreach ($this->sources->warmable() as $source) {
            $refreshed = $source->refresh();
            $ok = $ok && $refreshed;
            $rows[] = [$source->descriptor()->name => $refreshed ? 'ok' : 'failed'];
        }
        if ([] !== $rows) {
            $io->definitionList(...$rows);
        }

        return $ok ? Command::SUCCESS : Command::FAILURE;
    }
}
