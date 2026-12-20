<?php

declare(strict_types=1);

namespace App\Command;

use App\Mastr\DownloadProgress;
use App\Mastr\ExtractionScope;
use App\Mastr\MastrDownloader;
use App\Mastr\MastrExtractor;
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
    name: 'app:mastr:extract',
    description: 'Filters the MaStR full export on the municipality and writes mastr-schwabmuenchen.json',
    options: [
        new InputOption(
            'download',
            null,
            InputOption::VALUE_NONE,
            'Download the current full export into the directory first (kept for reruns)',
        ),
    ],
)]
final readonly class MastrExtractCommand
{
    public function __construct(
        private MastrExtractor $extractor,
        private MastrDownloader $downloader,
        private ClockInterface $clock,
        private PlaceConfig $places,
    ) {}

    public function __invoke(
        InputInterface $input,
        SymfonyStyle $io,
        #[Argument(
            description: 'Export ZIP or directory with the unpacked XML files (download directory with --download)',
        )]
        string $source,
        #[Option(description: 'Output file')]
        string $output = 'mastr-schwabmuenchen.json',
        #[Option(description: 'Places file from GET /api/internal/places (default: app.city.*)')]
        string $placesFile = '',
        #[Option(description: 'PLZ from the places file to extract (default: the first entry)')]
        string $plz = '',
    ): int {
        $download = true === $input->getOption('download');
        try {
            $definition = $this->places->load($placesFile, $plz);
        } catch (\RuntimeException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $scope = ExtractionScope::fromDefinition($definition);
        $label = basename($source);
        if ($download) {
            [$source, $label] = $this->download($source, $io);
        }

        if (!file_exists($source)) {
            $io->error(sprintf('Source not found: %s', $source));

            return Command::FAILURE;
        }

        $result = $this->extractor->extract($source, $scope);
        if ([] === $result->pvUnits) {
            $io->error('No solar units found for the place. Check the municipality key / postal codes.');

            return Command::FAILURE;
        }

        $payload = $result->toArray([
            'generatedAt' => $this->clock->now()->format(DATE_ATOM),
            'source' => $label,
            'plz' => $definition->plz,
            'name' => $definition->name,
            'municipalityKey' => $definition->municipalityKey,
            'postalCodes' => $definition->postalCodes,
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
            ...array_map(
                static fn(int|string $key, array $sum): array => [
                    'Comparison ' . $key => sprintf(
                        '%s kWp in %d units',
                        number_format($sum['kwp'], 1, ',', '.'),
                        $sum['units'],
                    ),
                ],
                array_keys($result->comparison),
                array_values($result->comparison),
            ),
        );
        if (
            ($result->stats['municipalOperatorIsPerson'] ?? 0) > 0
            || ($result->stats['municipalOperatorUnknown'] ?? 0) > 0
        ) {
            $io->warning(
                'Some entries of app.mastr.municipal_operators were ignored: unknown in Marktakteure or registered as natural person.',
            );
        }
        foreach ($result->unclassifiedCarriers as $number => $carrier) {
            $io->warning(sprintf(
                'Unit %s: energy carrier "%s" is neither renewable nor fossil by app.energy.*; it does not count as renewable.',
                $number,
                $carrier,
            ));
        }
        $io->success(sprintf('Written %s', $output));

        return Command::SUCCESS;
    }

    /**
     * @return array{string, string} source archive and its basename
     */
    private function download(string $source, SymfonyStyle $io): array
    {
        $url = $this->downloader->locateExportUrl();
        $label = basename($url);
        if (!is_dir($source)) {
            mkdir($source, 0o775, true);
        }
        $zip = rtrim($source, '/') . '/' . $label;
        if (!is_file($zip)) {
            $io->writeln(sprintf('Downloading %s …', $url));
            $this->downloader->download($url, $zip, static fn(DownloadProgress $progress) => $io->writeln(
                '  ' . $progress->format(),
            ));
        }

        return [$zip, $label];
    }
}
