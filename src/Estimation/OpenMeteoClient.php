<?php

declare(strict_types=1);

namespace App\Estimation;

use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches 15-minute global tilted irradiance (W/m²) from the Open-Meteo forecast API.
 * One request per plane, one after another: Open-Meteo answers 429 "Too many concurrent requests" to parallel calls.
 */
final readonly class OpenMeteoClient
{
    public const string ENDPOINT = 'https://api.open-meteo.com/v1/forecast';

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {}

    /**
     * @param array<string, PlaneOfArray> $planes keyed by PlaneOfArray::key()
     *
     * @return array<string, array<int, float|null>> plane key => unix timestamp (UTC) => GTI in W/m²
     */
    public function fetch(
        array $planes,
        float $latitude,
        float $longitude,
        int $pastDays = 2,
        int $forecastDays = 2,
        ?float $maxSeconds = null,
    ): array {
        // One request per plane: a time budget bounds all of them together, not each one
        $deadline = null === $maxSeconds ? null : microtime(true) + $maxSeconds;
        $series = [];
        foreach ($planes as $key => $plane) {
            $left = null === $deadline ? null : $deadline - microtime(true);
            if (null !== $left && $left <= 0.0) {
                throw new RuntimeException(sprintf('Open-Meteo did not answer within %.0f s.', $maxSeconds));
            }
            $response = $this->httpClient->request('GET', self::ENDPOINT, [
                ...(null === $left ? [] : ['max_duration' => $left]),
                'query' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'minutely_15' => 'global_tilted_irradiance',
                    'tilt' => $plane->tilt,
                    'azimuth' => $plane->azimuth,
                    'past_days' => $pastDays,
                    'forecast_days' => $forecastDays,
                    'timezone' => 'GMT',
                ],
                'timeout' => null === $left ? 15 : min(15.0, $left),
            ]);
            $series[$key] = $this->parse(IrradianceSeries::decode($response));
        }

        return $series;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<int, float|null>
     */
    public function parse(array $data): array
    {
        return IrradianceSeries::parse($data, 'minutely_15');
    }
}
