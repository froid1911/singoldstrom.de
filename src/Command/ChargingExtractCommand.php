<?php

declare(strict_types=1);

namespace App\Command;

use App\Charging\ChargingDownloader;
use App\Charging\ChargingExtractor;
use App\Charging\ChargingStationRecord;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:charging:extract',
    description: 'Filters the Ladesäulenregister CSV on the area around the town and writes charging-schwabmuenchen.json',
)]
final readonly class ChargingExtractCommand
{
    public function __construct(
        private ChargingExtractor $extractor,
        private ChargingDownloader $downloader,
        private ClockInterface $clock,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'CSV file of the register (target file with --download)')]
        string $source,
        #[Option(description: 'Output file')]
        string $output = 'charging-schwabmuenchen.json',
        #[Option(description: 'Download the current CSV first')]
        bool $download = false,
    ): int {
        $label = basename($source);
        if ($download) {
            $url = $this->downloader->locateCsvUrl();
            $label = basename((string) parse_url($url, PHP_URL_PATH));
            $io->writeln(sprintf('Downloading %s …', $url));
            $this->downloader->download($url, $source);
        }
        if (!is_file($source)) {
            $io->error(sprintf('File not found: %s', $source));

            return Command::FAILURE;
        }

        $result = $this->extractor->extract($source);
        if ([] === $result['stations']) {
            $io->error('No charging stations found in the area.');

            return Command::FAILURE;
        }

        $payload = [
            'meta' => [
                'generatedAt' => $this->clock->now()->format(DATE_ATOM),
                'source' => $label,
                'radiusKm' => $this->extractor->radiusKm,
                'scanned' => $result['scanned'],
            ],
            'stations' => array_map(
                static fn(ChargingStationRecord $record): array => $record->toArray(),
                $result['stations'],
            ),
        ];
        file_put_contents($output, json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
        ));

        $points = array_sum(array_map(
            static fn(ChargingStationRecord $record): int => $record->chargePointCount,
            $result['stations'],
        ));
        $io->definitionList(
            ['Scanned stations' => (string) $result['scanned']],
            ['Stations in area' => (string) count($result['stations'])],
            ['Charge points' => (string) $points],
        );
        $io->success(sprintf('Written %s', $output));

        return Command::SUCCESS;
    }
}
