<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches the Statistikamt Nord energy balance workbook for Hamburg and extracts its 2024 electricity values.
 */
final readonly class HamburgEnergyBalanceClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.hamburg.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array{year: int, annualMwh: float, householdsMwh: float, commercialMwh: float}|null
     */
    public function fetch(): ?array
    {
        try {
            $xlsx = $this->httpClient->request('GET', $this->endpoint, [
                'headers' => ['User-Agent' => 'Singoldstrom/1.0 (+https://singoldstrom.de)'],
                'timeout' => 45,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('Hamburg energy balance: ' . $exception->getMessage(), 0, $exception);
        }
        $path = tempnam(sys_get_temp_dir(), 'hamburg-xlsx-');
        if (false === $path) {
            throw new RuntimeException('Hamburg energy balance: could not create temporary file.');
        }
        try {
            if (false === file_put_contents($path, $xlsx)) {
                throw new RuntimeException('Hamburg energy balance: could not write temporary file.');
            }

            return HamburgEnergyBalanceParser::parse($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
