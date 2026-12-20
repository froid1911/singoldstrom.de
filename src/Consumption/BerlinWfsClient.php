<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches Berlin's electricity consumption from the Umweltatlas WFS: totals by district and PLZ plus the detailed
 * household/commercial split. The WFS exposes no year in the detail layers, so the shares are applied to the latest
 * total year.
 */
final readonly class BerlinWfsClient
{
    private const array YEARS = [2012, 2013, 2014, 2015, 2016, 2017, 2018, 2019, 2020, 2021, 2022, 2023, 2024, 2025];

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.consumption.berlin.endpoint%')]
        private string $endpoint,
    ) {}

    /**
     * @return array{bezirke: list<array{key: string, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float, dataYear: int}>, plz: list<array{key: string, annualMwh: float, householdsMwh: float, commercialMwh: float, municipalMwh: float, dataYear: int}>}
     */
    public function fetch(): array
    {
        $totalFields = array_merge(
            ['aktuellstes_jahr'],
            array_map(static fn(int $year): string => 'j' . $year . 'g', self::YEARS),
        );
        $detailFields = [
            'verbr_gewerbe',
            'verbr_haushalt',
            'verbr_nachtspeicher',
            'verbr_waermepumpe',
            'verbr_lastgangkunde',
        ];

        $bezirkTotals = $this->request('b_verbrauchstrombez', 'bezirk', $totalFields);
        $bezirkDetails = $this->request('verbrauchstrombez_detail', 'bezirk', $detailFields);
        $plzTotals = $this->request('c_verbrauchstromplz', 'plz', $totalFields);
        $plzDetails = $this->request('verbrauchstromplz_detail', 'plz', $detailFields);

        return [
            'bezirke' => BerlinWfsParser::parse($bezirkTotals, $bezirkDetails, 'bezirk'),
            'plz' => BerlinWfsParser::parse($plzTotals, $plzDetails, 'plz'),
        ];
    }

    /**
     * @param list<string> $fields
     *
     * @return list<array<array-key, mixed>>
     */
    private function request(string $layer, string $keyField, array $fields): array
    {
        try {
            $data = $this->httpClient->request('GET', $this->endpoint, [
                'query' => [
                    'service' => 'WFS',
                    'version' => '2.0.0',
                    'request' => 'GetFeature',
                    'typeNames' => 'ua_stromverbrauch:' . $layer,
                    'outputFormat' => 'application/json',
                    'propertyName' => implode(',', [$keyField, ...$fields]),
                ],
                'timeout' => 40,
            ])->toArray();
        } catch (ExceptionInterface $exception) {
            throw new RuntimeException('Berlin WFS: ' . $exception->getMessage(), 0, $exception);
        }
        $features = $data['features'] ?? null;
        if (!is_array($features)) {
            throw new RuntimeException('Berlin WFS: response without features.');
        }
        $list = [];
        foreach ($features as $feature) {
            if (!is_array($feature)) {
                continue;
            }

            $list[] = $feature;
        }

        return $list;
    }
}
