<?php

declare(strict_types=1);

namespace App\Charging;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds the current CSV of the Ladesäulenregister on the download page and downloads it.
 */
final readonly class ChargingDownloader
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.charging.download_page%')]
        private string $downloadPage,
    ) {}

    public function locateCsvUrl(): string
    {
        $html = $this->httpClient->request('GET', $this->downloadPage)->getContent();
        $match = [];
        if (1 !== preg_match('/href="([^"]*Ladesaeulenregister[^"]*\.csv[^"]*)"/i', $html, $match)) {
            throw new RuntimeException('No Ladesäulenregister CSV link found on ' . $this->downloadPage);
        }

        $url = html_entity_decode($match[1]);
        if (str_starts_with($url, '/')) {
            $parts = parse_url($this->downloadPage);
            $url = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . $url;
        }

        return $url;
    }

    public function download(string $url, string $target): void
    {
        $response = $this->httpClient->request('GET', $url, ['timeout' => 60]);
        $handle = fopen($target, 'wb');
        if (false === $handle) {
            throw new RuntimeException('Cannot write ' . $target);
        }
        try {
            foreach ($this->httpClient->stream($response) as $chunk) {
                fwrite($handle, $chunk->getContent());
            }
        } finally {
            fclose($handle);
        }
    }
}
