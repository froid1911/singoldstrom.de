<?php

declare(strict_types=1);

namespace App\Wind;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Hourly wind speed (100 m above ground) from the Open-Meteo forecast API, which uses the DWD ICON models for
 * Central Europe. Unit m/s, timestamps in UTC.
 */
final readonly class WindForecastClient
{
    public const string ENDPOINT = 'https://api.open-meteo.com/v1/forecast';

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.wind.endpoint%')]
        private string $endpoint = self::ENDPOINT,
    ) {}

    /**
     * @return array<int, float> unix timestamp (start of hour, UTC) => wind speed in m/s
     */
    public function forecast(float $latitude, float $longitude, int $pastDays = 1, int $forecastDays = 2): array
    {
        $data = $this->httpClient->request('GET', $this->endpoint, [
            'query' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'hourly' => 'wind_speed_100m',
                'wind_speed_unit' => 'ms',
                'past_days' => $pastDays,
                'forecast_days' => $forecastDays,
                'timezone' => 'GMT',
            ],
            'timeout' => 30,
            'max_duration' => 45,
        ])->toArray();
        $hourly = $data['hourly'] ?? null;
        $times = is_array($hourly) ? $hourly['time'] ?? null : null;
        $values = is_array($hourly) ? $hourly['wind_speed_100m'] ?? null : null;
        if (!is_array($times) || !is_array($values)) {
            throw new RuntimeException('Open-Meteo response has no hourly.wind_speed_100m');
        }
        $utc = new DateTimeZone('UTC');
        $series = [];
        foreach ($times as $index => $time) {
            $date = is_string($time) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $time, $utc) : false;
            $value = $values[$index] ?? null;
            if (false === $date || !is_int($value) && !is_float($value)) {
                continue;
            }
            $series[$date->getTimestamp()] = max(0.0, (float) $value);
        }
        if ([] === $series) {
            throw new RuntimeException('Open-Meteo response has no valid wind values');
        }
        ksort($series);

        return $series;
    }
}
