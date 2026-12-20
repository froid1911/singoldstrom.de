<?php

declare(strict_types=1);

namespace App\Place;

use Override;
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

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.map.user_agent%')]
        private string $userAgent,
    ) {}

    #[Override]
    public function geocode(string $plz): ?GeocodedPlace
    {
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

        return is_array($first) ? NominatimPlaceParser::parse($first, $plz) : null;
    }
}
