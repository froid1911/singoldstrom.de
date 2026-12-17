<?php

declare(strict_types=1);

namespace App\Command;

use App\Mastr\MastrDownloader;
use App\Mastr\MastrExtractor;
use App\Mastr\MunicipalityFilter;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mastr:extract',
    description: 'Filters the MaStR full export on the municipality and writes mastr-schwabmuenchen.json',
)]
final readonly class MastrExtractCommand
{
    public function __construct(
        private MastrExtractor $extractor,
        private MastrDownloader $downloader,
        private ClockInterface $clock,
        private MunicipalityFilter $filter,
    ) {}

    /**
     * @param string $directory directory with the unpacked XML files (target directory with --download)
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Directory with the unpacked XML files')]
        string $directory,
        #[Option(description: 'Output file')]
        string $output = 'mastr-schwabmuenchen.json',
        #[Option(description: 'Download and unpack the current full export into the directory first')]
        bool $download = false,
    ): int {
        $source = 'MaStR Gesamtdatenexport';
        if ($download) {
            $url = $this->downloader->locateExportUrl();
            $source = basename($url);
            $zip = rtrim($directory, '/') . '/' . $source;
            if (!is_dir($directory)) {
                mkdir($directory, 0o775, true);
            }
            if (!is_file($zip)) {
                $io->writeln(sprintf('Downloading %s …', $url));
                $this->downloader->download($url, $zip);
            }
            $files = $this->downloader->unpack($zip, $directory);
            $io->writeln(sprintf('Unpacked %d files.', count($files)));
        }

        if (!is_dir($directory)) {
            $io->error(sprintf('Directory not found: %s', $directory));

            return Command::FAILURE;
        }

        $result = $this->extractor->extract($directory);
        if ([] === $result->pvUnits) {
            $io->error('No solar units found for the municipality. Check app.city.municipality_key.');

            return Command::FAILURE;
        }

        $payload = $result->toArray([
            'generatedAt' => $this->clock->now()->format(DATE_ATOM),
            'source' => $source,
            'municipalityKey' => $this->filter->municipalityKey,
            'postalCodes' => $this->filter->postalCodes,
        ]);
        file_put_contents($output, json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
        ));

        $operatingKwp = 0.0;
        foreach ($result->pvUnits as $unit) {
            $operatingKwp += $unit->status->counts() ? $unit->grossKwp : 0.0;
        }
        $storageKwh = 0.0;
        foreach ($result->storageUnits as $unit) {
            $storageKwh += $unit->status->counts() ? $unit->usableKwh : 0.0;
        }

        $io->definitionList(
            ['Solar units' => count($result->pvUnits)],
            ['Operating kWp' => number_format($operatingKwp, 1, ',', '.')],
            ['Storage units' => count($result->storageUnits)],
            ['Operating storage kWh' => number_format($storageKwh, 1, ',', '.')],
            ...array_map(
                static fn(string $key, int|float|string $value): array => [$key => (string) $value],
                array_keys($result->stats),
                $result->stats,
            ),
        );
        $io->success(sprintf('Written %s', $output));

        return Command::SUCCESS;
    }
}
