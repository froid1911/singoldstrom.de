<?php

declare(strict_types=1);

namespace App\Estimation;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Fetches 15-minute global tilted irradiance (W/m²) from the Open-Meteo forecast API.
 * One request per plane; all requests run concurrently (Symfony HttpClient responses are lazy).
 */
final readonly class OpenMeteoClient
{
    public const string ENDPOINT = 'https://api.open-meteo.com/v1/forecast';

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.city.latitude%')]
        private float $latitude,
        #[Autowire('%app.city.longitude%')]
        private float $longitude,
    ) {}

    /**
     * @param array<string, PlaneOfArray> $planes keyed by PlaneOfArray::key()
     *
     * @return array<string, array<int, float|null>> plane key => unix timestamp (UTC) => GTI in W/m²
     */
    public function fetch(array $planes, int $pastDays = 2, int $forecastDays = 2): array
    {
        /** @var array<string, ResponseInterface> $responses */
        $responses = [];
        foreach ($planes as $key => $plane) {
            $responses[$key] = $this->httpClient->request('GET', self::ENDPOINT, [
                'query' => [
                    'latitude' => $this->latitude,
                    'longitude' => $this->longitude,
                    'minutely_15' => 'global_tilted_irradiance',
                    'tilt' => $plane->tilt,
                    'azimuth' => $plane->azimuth,
                    'past_days' => $pastDays,
                    'forecast_days' => $forecastDays,
                    'timezone' => 'GMT',
                ],
                'timeout' => 15,
            ]);
        }

        $series = [];
        foreach ($responses as $key => $response) {
            $series[$key] = $this->parse($response->toArray());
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
        $block = $data['minutely_15'] ?? null;
        $times = is_array($block) ? $block['time'] ?? null : null;
        $values = is_array($block) ? $block['global_tilted_irradiance'] ?? null : null;
        if (!is_array($times) || !is_array($values)) {
            throw new RuntimeException('Open-Meteo response has no minutely_15.global_tilted_irradiance');
        }

        $utc = new DateTimeZone('UTC');
        $series = [];
        foreach ($times as $index => $time) {
            $date = is_string($time) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $time, $utc) : false;
            if (false === $date) {
                continue;
            }
            $value = $values[$index] ?? null;
            $series[$date->getTimestamp()] = is_int($value) || is_float($value) ? max(0.0, (float) $value) : null;
        }

        return $series;
    }
}
