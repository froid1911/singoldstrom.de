<?php

declare(strict_types=1);

namespace App\Mastr;

use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use ZipArchive;

/**
 * Finds, downloads and selectively unpacks the MaStR full export.
 * The file name contains the export date, so the link is read from the download page.
 */
final readonly class MastrDownloader
{
    public const string DOWNLOAD_PAGE = 'https://www.marktstammdatenregister.de/MaStR/Datendownload';

    /** Entries we need from the ZIP (several GB in total, we only unpack these) */
    private const string ENTRY_PATTERN = '/^(Katalogwerte|EinheitenSolar(_\d+)?|EinheitenStromSpeicher(_\d+)?|AnlagenStromSpeicher(_\d+)?)\.xml$/';

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {}

    public function locateExportUrl(): string
    {
        $html = $this->httpClient->request('GET', self::DOWNLOAD_PAGE)->getContent();
        $match = [];
        if (1 !== preg_match('/href="([^"]*Gesamtdatenexport_\d{8}[^"]*\.zip)"/i', $html, $match)) {
            throw new RuntimeException('No Gesamtdatenexport link found on ' . self::DOWNLOAD_PAGE);
        }

        $url = html_entity_decode($match[1]);
        if (str_starts_with($url, '/')) {
            $url = 'https://www.marktstammdatenregister.de' . $url;
        }

        return $url;
    }

    public function download(string $url, string $target): void
    {
        $handle = fopen($target . '.part', 'wb');
        if (false === $handle) {
            throw new RuntimeException('Cannot write ' . $target);
        }

        try {
            $response = $this->httpClient->request('GET', $url, ['timeout' => 120, 'max_duration' => 0]);
            foreach ($this->httpClient->stream($response) as $chunk) {
                fwrite($handle, $chunk->getContent());
            }
        } finally {
            fclose($handle);
        }

        rename($target . '.part', $target);
    }

    /**
     * @return list<string> unpacked file names
     */
    public function unpack(string $zipFile, string $directory): array
    {
        $zip = new ZipArchive();
        if (true !== $zip->open($zipFile)) {
            throw new RuntimeException('Cannot open ' . $zipFile);
        }

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (false !== $name && 1 === preg_match(self::ENTRY_PATTERN, basename($name))) {
                $entries[] = $name;
            }
        }

        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create ' . $directory);
        }
        $zip->extractTo($directory, $entries);
        $zip->close();

        return array_map(basename(...), $entries);
    }
}
