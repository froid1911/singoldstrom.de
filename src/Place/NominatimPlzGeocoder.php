<?php

declare(strict_types=1);

namespace App\Place;

use Override;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Postal code lookup against OpenStreetMap Nominatim. No API key; the user agent must identify the app
 * (https://operations.osmfoundation.org/policies/nominatim/). Results are cached in the place table.
 */
final readonly class NominatimPlzGeocoder implements PlzGeocoder
{
    public const string ENDPOINT = 'https://nominatim.openstreetmap.org/search';
    private const string NEGATIVE_PREFIX = 'singoldstrom.geocoder.negative.';
    private const string RATE_KEY = 'singoldstrom.geocoder.rate';
    private const int NEGATIVE_TTL_SECONDS = 86_400;
    private const int RATE_WINDOW_SECONDS = 3_600;
    private const int RATE_MAX_REQUESTS = 60;
    private const int RATE_MIN_INTERVAL_SECONDS = 1;

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.map.user_agent%')]
        private string $userAgent,
        #[Autowire(service: 'cache.monitoring')]
        private ?CacheItemPoolInterface $cache = null,
        private ?ClockInterface $clock = null,
    ) {}

    #[Override]
    public function geocode(string $plz): ?GeocodedPlace
    {
        if (1 !== preg_match('/^\d{5}$/', $plz)) {
            return null;
        }
        if (null !== $this->cache && $this->cache->getItem(self::NEGATIVE_PREFIX . $plz)->isHit()) {
            return null;
        }
        $this->assertWithinRateLimit();
        try {
            $response = $this->httpClient->request('GET', self::ENDPOINT, [
                'query' => [
                    'postalcode' => $plz,
                    'country' => 'Germany',
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'limit' => 1,
                ],
                'headers' => ['User-Agent' => $this->userAgent],
                'timeout' => 10,
            ]);
            $status = $response->getStatusCode();
            if (404 === $status) {
                return null;
            }
            if ($status >= 400) {
                throw new GeocodingFailed(sprintf('Nominatim answered with HTTP %d.', $status));
            }
            $data = $response->toArray(false);
        } catch (HttpClientException $exception) {
            throw new GeocodingFailed('Nominatim ist nicht erreichbar: ' . $exception->getMessage(), 0, $exception);
        }

        $first = $data[0] ?? null;
        $place = is_array($first) ? NominatimPlaceParser::parse($first, $plz) : null;
        if (null === $place) {
            $this->rememberNotFound($plz);
        }

        return $place;
    }

    private function assertWithinRateLimit(): void
    {
        if (null === $this->cache) {
            return;
        }
        $now = ($this->clock?->now() ?? new \DateTimeImmutable())->getTimestamp();
        $item = $this->cache->getItem(self::RATE_KEY);
        /** @var array{windowStart:int,count:int,last:int}|null $bucket */
        $bucket = $item->isHit() && is_array($item->get()) ? $item->get() : null;
        $windowStart = $bucket['windowStart'] ?? $now;
        $count = $bucket['count'] ?? 0;
        $last = $bucket['last'] ?? 0;
        if (($now - $windowStart) >= self::RATE_WINDOW_SECONDS) {
            $windowStart = $now;
            $count = 0;
        }
        if (($now - $last) < self::RATE_MIN_INTERVAL_SECONDS || $count >= self::RATE_MAX_REQUESTS) {
            throw new GeocodingFailed('Zu viele Nominatim-Anfragen; bitte später erneut versuchen.');
        }
        $item->set(['windowStart' => $windowStart, 'count' => $count + 1, 'last' => $now]);
        $item->expiresAfter(self::RATE_WINDOW_SECONDS);
        $this->cache->save($item);
    }

    private function rememberNotFound(string $plz): void
    {
        if (null === $this->cache) {
            return;
        }
        $item = $this->cache->getItem(self::NEGATIVE_PREFIX . $plz);
        $item->set(true);
        $item->expiresAfter(self::NEGATIVE_TTL_SECONDS);
        $this->cache->save($item);
    }
}
