<?php

declare(strict_types=1);

namespace App\Command;

use App\Charging\ChargingDownloader;
use App\Charging\ChargingExtractor;
use App\Charging\ChargingStationRecord;
use App\Place\PlaceConfig;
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
        private PlaceConfig $places,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'CSV file of the register (target file with --download)')]
        string $source,
        #[Option(description: 'Output file')]
        string $output = 'charging-schwabmuenchen.json',
        #[Option(description: 'Download the current CSV first')]
        bool $download = false,
        #[Option(description: 'Places file from GET /api/internal/places (default: app.city.*)')]
        string $placesFile = '',
        #[Option(description: 'PLZ from the places file to extract (default: the first entry)')]
        string $plz = '',
        #[Option(description: 'Export all stations of Germany instead of the radius around one place')]
        bool $all = false,
    ): int {
        $definition = null;
        if (!$all) {
            try {
                $definition = $this->places->load($placesFile, $plz);
            } catch (\RuntimeException $exception) {
                $io->error($exception->getMessage());

                return Command::FAILURE;
            }
        }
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

        $result = $all
            ? $this->extractor->extractAll($source)
            : $this->extractor->extract($source, $definition->latitude, $definition->longitude);
        if ([] === $result['stations']) {
            $io->error('No charging stations found.');

            return Command::FAILURE;
        }

        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;
        $meta = [
            'generatedAt' => $this->clock->now()->format(DATE_ATOM),
            'source' => $label,
            'national' => $all,
            'plz' => $definition?->plz,
            'radiusKm' => $this->extractor->radiusKm,
            'scanned' => $result['scanned'],
        ];
        if ($all) {
            // NDJSON: a meta line followed by one station per line, so large nationwide files can be streamed/split
            $handle = fopen($output, 'wb');
            if (false === $handle) {
                $io->error(sprintf('Cannot write %s', $output));

                return Command::FAILURE;
            }
            try {
                fwrite($handle, json_encode(['meta' => $meta], $flags) . "\n");
                foreach ($result['stations'] as $record) {
                    fwrite($handle, json_encode($record->toArray(), $flags) . "\n");
                }
            } finally {
                fclose($handle);
            }
        } else {
            file_put_contents($output, json_encode([
                'meta' => $meta,
                'stations' => array_map(
                    static fn(ChargingStationRecord $record): array => $record->toArray(),
                    $result['stations'],
                ),
            ], $flags));
        }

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
