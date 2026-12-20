<?php

declare(strict_types=1);

namespace App\Hydro;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Daily modelled river discharge from the Open-Meteo Flood API (GloFAS v4, ~5 km grid).
 * Used only as a clearly marked fallback for places without an official gauge.
 */
final readonly class GlofasClient
{
    public const string ENDPOINT = 'https://flood-api.open-meteo.com/v1/flood';

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.hydro.flood_endpoint%')]
        private string $endpoint = self::ENDPOINT,
    ) {}

    /**
     * @return array<string, float> Y-m-d (UTC model date) => river discharge in m³/s
     */
    public function daily(float $latitude, float $longitude, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $utc = new DateTimeZone('UTC');
        $data = $this->httpClient->request('GET', $this->endpoint, [
            'query' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'daily' => 'river_discharge',
                'start_date' => $from->setTimezone($utc)->format('Y-m-d'),
                'end_date' => $to->setTimezone($utc)->format('Y-m-d'),
                'timezone' => 'GMT',
            ],
            'timeout' => 30,
            'max_duration' => 45,
        ])->getContent();
        $decoded = json_decode($data, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Open-Meteo Flood response is not valid JSON');
        }
        $daily = $decoded['daily'] ?? null;
        $times = is_array($daily) ? $daily['time'] ?? null : null;
        $values = is_array($daily) ? $daily['river_discharge'] ?? null : null;
        if (!is_array($times) || !is_array($values)) {
            throw new RuntimeException('Open-Meteo Flood response has no daily.river_discharge');
        }
        $result = [];
        foreach ($times as $index => $time) {
            $value = $values[$index] ?? null;
            if (!is_string($time) || !is_int($value) && !is_float($value)) {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $time, $utc);
            if (false === $date || $date->format('Y-m-d') !== $time) {
                continue;
            }
            $result[$time] = max(0.0, (float) $value);
        }
        if ([] === $result) {
            throw new RuntimeException('Open-Meteo Flood response has no valid daily rows');
        }
        ksort($result);

        return $result;
    }
}
