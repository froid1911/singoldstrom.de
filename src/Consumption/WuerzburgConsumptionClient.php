<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches aggregated electricity consumption for one municipality from the Open Data Portal Würzburg
 * (Mainfranken Netze / Stadtwerke Würzburg).
 */
final readonly class WuerzburgConsumptionClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.wuerzburg.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array{year: int, householdsMwh: float, commercialMwh: float, municipalMwh: float}|null
     */
    public function fetch(string $ort): ?array
    {
        $query = http_build_query(
            [
                'where' => sprintf('sparte="Strom" AND ort="%s"', str_replace('"', '\\"', $ort)),
                'order_by' => 'abrechnungsjahr DESC',
                'limit' => 100,
                'select' => 'ort,sektor,abrechnungsjahr,energiemenge,kommunal',
            ],
            '',
            '&',
            PHP_QUERY_RFC3986,
        );
        try {
            $body = $this->httpClient->request('GET', $this->endpoint . '?' . $query, [
                'headers' => ['User-Agent' => 'Singoldstrom/1.0 (+https://singoldstrom.de)'],
                'timeout' => 30,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('Würzburg Open Data: ' . $exception->getMessage(), 0, $exception);
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Würzburg Open Data: invalid JSON response.');
        }

        return WuerzburgConsumptionParser::parse($decoded);
    }
}
