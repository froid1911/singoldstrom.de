<?php

declare(strict_types=1);

namespace App\Consumption;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Downloads the CSV export for one Rheinland-Pfalz region code (10 digits) from the Energieatlas RLP.
 * A missing row returns null; transport/HTTP failures raise so the provider can fall back.
 */
final readonly class RlpConsumptionClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.rlp.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array{annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float, year: int, status: string, name: string}|null
     */
    public function fetch(string $code): ?array
    {
        if (1 !== preg_match('/^\d{10}$/', $code)) {
            throw new InvalidArgumentException(sprintf('Invalid RLP region code "%s".', $code));
        }
        try {
            $csv = $this->httpClient
                ->request(
                    'GET',
                    strtr($this->endpoint, ['{code}' => $code]),
                    [
                        'headers' => ['User-Agent' => 'Singoldstrom/1.0 (+https://singoldstrom.de)'],
                        'timeout' => 40,
                    ],
                )
                ->getContent();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('RLP Energieatlas: ' . $exception->getMessage(), 0, $exception);
        }

        return RlpConsumptionParser::parse($csv, $code);
    }
}
