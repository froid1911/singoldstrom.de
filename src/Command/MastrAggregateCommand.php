<?php

declare(strict_types=1);

namespace App\Command;

use App\Mastr\DownloadProgress;
use App\Mastr\Germany\GermanyAggregator;
use App\Mastr\MastrDownloader;
use RuntimeException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:mastr:aggregate',
    description: 'Aggregates the MaStR full export for all German postal codes and writes mastr-germany.ndjson',
    options: [
        new InputOption(
            'download',
            null,
            InputOption::VALUE_NONE,
            'Download the current full export into the directory first (kept for reruns)',
        ),
    ],
)]
final readonly class MastrAggregateCommand
{
    private const int FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;

    public function __construct(
        private GermanyAggregator $aggregator,
        private MastrDownloader $downloader,
        private ClockInterface $clock,
    ) {}

    public function __invoke(
        InputInterface $input,
        SymfonyStyle $io,
        #[Argument(
            description: 'Export ZIP or directory with the unpacked XML files (download directory with --download)',
        )]
        string $source,
        #[Option(description: 'Output file (NDJSON: meta line, then one line per postal code)')]
        string $output = 'mastr-germany.ndjson',
    ): int {
        $download = true === $input->getOption('download');
        if ($download) {
            $url = $this->downloader->locateExportUrl();
            if (!is_dir($source)) {
                mkdir($source, 0o775, true);
            }
            $zip = rtrim($source, '/') . '/' . basename($url);
            if (!is_file($zip)) {
                $io->writeln(sprintf('Downloading %s …', $url));
                $this->downloader->download($url, $zip, static fn(DownloadProgress $progress) => $io->writeln(
                    '  ' . $progress->format(),
                ));
            }
            $source = $zip;
        }
        if (!file_exists($source)) {
            $io->error(sprintf('Source not found: %s', $source));

            return Command::FAILURE;
        }

        $payload = $this->aggregator->aggregate($source, $this->clock->now());
        $handle = fopen($output, 'wb');
        if (false === $handle) {
            $io->error(sprintf('Cannot write %s', $output));

            return Command::FAILURE;
        }
        try {
            fwrite($handle, self::encode(['meta' => $payload['meta']]) . "\n");
            foreach ($payload['places'] as $plz => $data) {
                fwrite($handle, self::encode(['plz' => (string) $plz, 'data' => $data]) . "\n");
            }
        } finally {
            fclose($handle);
        }

        $meta = $payload['meta'];
        $io->definitionList(
            ['Postal codes with data' => (string) $meta['places']],
            ['Solar units' => (string) $meta['solar']],
            ['Storage units' => (string) $meta['storage']],
            ['Hydro units' => (string) $meta['hydro']],
            ['Skipped without PLZ' => (string) $meta['skippedWithoutPlz']],
            ['Plant points' => (string) $meta['points']],
        );
        $size = filesize($output);
        $io->success(sprintf('Written %s (%.1f MB)', $output, false === $size ? 0.0 : $size / 1e6));

        return Command::SUCCESS;
    }

    private static function encode(mixed $value): string
    {
        $json = json_encode($value, self::FLAGS);
        if (!is_string($json)) {
            throw new RuntimeException('JSON encoding failed');
        }

        return $json;
    }
}
