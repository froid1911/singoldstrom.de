<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches the city-wide electricity delivery of Stuttgart from the Open Data Stuttgart CSV.
 */
final readonly class StuttgartConsumptionClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.stuttgart.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array{year: int, annualMwh: float}|null
     */
    public function fetch(): ?array
    {
        try {
            $csv = $this->httpClient->request('GET', $this->endpoint, [
                'headers' => ['User-Agent' => 'Singoldstrom/1.0 (+https://singoldstrom.de)'],
                'timeout' => 30,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('Stuttgart Open Data: ' . $exception->getMessage(), 0, $exception);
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
            $cells = StuttgartCsv::cells($line);
            if (null === $columns) {
                $columns = StuttgartCsv::columns($cells);
                continue;
            }
            if (count($cells) <= max($columns)) {
                continue;
            }
            $row = self::row($cells, $columns);
            if (null === $row) {
                continue;
            }
            if (null === $latest || $row['year'] > $latest['year']) {
                $latest = $row;
            }
        }

        return $latest;
    }

    /**
     * @param list<string> $cells
     * @param array{year: int, feature: int, category: int, scope: int, unit: int, value: int} $columns
     *
     * @return array{year: int, annualMwh: float}|null
     */
    private static function row(array $cells, array $columns): ?array
    {
        if ('Energieverbrauch' !== trim($cells[$columns['feature']])) {
            return null;
        }
        if ('Stromverbrauch' !== trim($cells[$columns['category']])) {
            return null;
        }
        if ('insgesamt' !== trim($cells[$columns['scope']])) {
            return null;
        }
        $year = (int) trim($cells[$columns['year']]);
        $value = StuttgartCsv::number($cells[$columns['value']]);
        if ($year < 2000 || null === $value || $value <= 0) {
            return null;
        }
        $mwh = match (strtoupper(trim($cells[$columns['unit']]))) {
            'GWH' => $value * 1000.0,
            'MWH' => $value,
            'KWH' => $value / 1000.0,
            default => null,
        };

        return null === $mwh ? null : ['year' => $year, 'annualMwh' => round($mwh, 1)];
    }
}
