<?php

declare(strict_types=1);

namespace App\Hydro;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * PEGELONLINE REST API of the German federal waterways administration (WSV), licence DL-DE-Zero-2.0.
 * Stations are queried by coordinates and must expose a discharge (Q) time series in m³/s.
 */
final readonly class PegelOnlineClient
{
    public const string BASE_URL = 'https://pegelonline.wsv.de/webservices/rest-api/v2';

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.hydro.pegelonline_endpoint%')]
        private string $baseUrl = self::BASE_URL,
    ) {}

    /**
     * @return list<PegelStation> nearest first
     */
    public function stationsNear(float $latitude, float $longitude, float $radiusKm): array
    {
        $data = $this->get(self::BASE_URL . '/stations.json', [
            'timeseries' => 'Q',
            'includeTimeseries' => 'true',
            'includeCurrentMeasurement' => 'true',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius' => $radiusKm,
        ]);
        if (!array_is_list($data)) {
            throw new RuntimeException('PEGELONLINE stations response is not a list');
        }

        return new PegelOnlineStationParser()->parse($data, $latitude, $longitude);
    }

    /**
     * Discharge values of one station. PEGELONLINE returns at most the last 31 days.
     *
     * @return array<int, float> unix timestamp (UTC) => m³/s
     */
    public function measurements(string $uuid, DateTimeImmutable $from): array
    {
        $data = $this->get(sprintf('%s/stations/%s/Q/measurements.json', self::BASE_URL, rawurlencode($uuid)), [
            'start' => $from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
        ]);

        return new PegelOnlineMeasurementParser()->parse($data);
    }

    /**
     * @param array<string, int|float|string> $query
     *
     * @return array<array-key, mixed>
     */
    private function get(string $url, array $query): array
    {
        $data = $this->httpClient->request('GET', $url, [
            'query' => $query,
            'timeout' => 30,
            'max_duration' => 45,
        ])->getContent();
        $decoded = json_decode($data, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('PEGELONLINE response is not valid JSON');
        }

        return $decoded;
    }
}
