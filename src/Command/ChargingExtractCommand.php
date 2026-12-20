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
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:charging:extract',
    description: 'Filters the Ladesäulenregister CSV on the area around the town and writes charging-schwabmuenchen.json',
    options: [
        new InputOption('download', null, InputOption::VALUE_NONE, 'Download the current CSV first'),
        new InputOption(
            'all',
            null,
            InputOption::VALUE_NONE,
            'Export all stations of Germany instead of the radius around one place',
        ),
    ],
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
        InputInterface $input,
        SymfonyStyle $io,
        #[Argument(description: 'CSV file of the register (target file with --download)')]
        string $source,
        #[Option(description: 'Output file')]
        string $output = 'charging-schwabmuenchen.json',
        #[Option(description: 'Places file from GET /api/internal/places (default: app.city.*)')]
        string $placesFile = '',
        #[Option(description: 'PLZ from the places file to extract (default: the first entry)')]
        string $plz = '',
    ): int {
        $download = true === $input->getOption('download');
        $all = true === $input->getOption('all');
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

        $result = null === $definition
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
        if ($all && !$this->writeNdjson($output, $meta, $result, $flags)) {
            $io->error(sprintf('Cannot write %s', $output));

            return Command::FAILURE;
        }
        if (!$all) {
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

    /**
     * NDJSON: a meta line followed by one station per line, so large nationwide files can be streamed/split.
     *
     * @param array<string, mixed> $meta
     * @param array{scanned: int, stations: list<ChargingStationRecord>} $result
     */
    private function writeNdjson(string $output, array $meta, array $result, int $flags): bool
    {
        $handle = fopen($output, 'wb');
        if (false === $handle) {
            return false;
        }
        try {
            fwrite($handle, self::encode(['meta' => $meta], $flags) . "\n");
            foreach ($result['stations'] as $record) {
                fwrite($handle, self::encode($record->toArray(), $flags) . "\n");
            }
        } finally {
            fclose($handle);
        }

        return true;
    }

    private static function encode(mixed $value, int $flags): string
    {
        $json = json_encode($value, $flags);
        if (!is_string($json)) {
            throw new \RuntimeException('JSON encoding failed');
        }

        return $json;
    }
}
