<?php

declare(strict_types=1);

namespace App\Mastr;

use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds and downloads the MaStR full export (the extractor reads it straight from the ZIP).
 * The file name contains the export date, so the link is read from the download page.
 */
final readonly class MastrDownloader
{
    public const string DOWNLOAD_PAGE = 'https://www.marktstammdatenregister.de/MaStR/Datendownload';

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
}
