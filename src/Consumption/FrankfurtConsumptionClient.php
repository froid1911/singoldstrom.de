<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches the annual electricity consumption of Frankfurt am Main from the city's Open Data CSV.
 * Columns: Jahr;Haushalte;insgesamt;Gewerbe (MWh), 2011–2024.
 */
final readonly class FrankfurtConsumptionClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.frankfurt.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array{year: int, annualMwh: float, householdsMwh: float, commercialMwh: float}|null
     */
    public function fetch(): ?array
    {
        try {
            $csv = $this->httpClient->request('GET', $this->endpoint, [
                'headers' => ['User-Agent' => 'Singoldstrom/1.0 (+https://singoldstrom.de)'],
                'timeout' => 30,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('Frankfurt Open Data: ' . $exception->getMessage(), 0, $exception);
        }

        $lines = preg_split('/\R/', $csv);
        if (!is_array($lines)) {
            return null;
        }
        $columns = null;
        $latest = null;
        foreach ($lines as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }
            $cells = FrankfurtCsv::cells($line);
            if (null === $columns) {
                $columns = FrankfurtCsv::columns($cells);
                continue;
            }
            if (count($cells) <= max($columns)) {
                continue;
            }
            $year = (int) trim($cells[$columns['year']]);
            $total = self::number($cells[$columns['total']]);
            if ($year < 2000 || $total <= 0) {
                continue;
            }
            if (null === $latest || $year > $latest['year']) {
                $latest = [
                    'year' => $year,
                    'annualMwh' => round($total, 1),
                    'householdsMwh' => round(self::number($cells[$columns['households']]), 1),
                    'commercialMwh' => round(self::number($cells[$columns['commercial']]), 1),
                ];
            }
        }

        return $latest;
    }

    private static function number(string $value): float
    {
        $value = trim($value);

        return is_numeric($value) ? max(0.0, (float) $value) : 0.0;
    }
}
