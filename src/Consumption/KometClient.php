<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Downloads the UBA KomET SDMX dataset (final energy consumption of participating municipalities) and parses the
 * latest electricity row per municipality/district.
 */
final readonly class KometClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.komet.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array<string, array{name: string, year: int, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float}>
     */
    public function fetch(): array
    {
        try {
            $payload = $this->httpClient->request('GET', $this->endpoint, [
                'query' => ['format' => 'jsondata'],
                'headers' => ['Accept' => 'application/json'],
                'timeout' => 90,
            ])->toArray();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('UBA KomET: ' . $exception->getMessage(), 0, $exception);
        }
        if (!is_array($payload)) {
            throw new RuntimeException('UBA KomET: invalid response.');
        }
        $errors = $payload['errors'] ?? null;
        if (is_array($errors) && [] !== $errors) {
            throw new RuntimeException('UBA KomET: query returned errors.');
        }

        /** @var array<array-key, mixed> $payload */
        return KometParser::parse($payload);
    }
}
