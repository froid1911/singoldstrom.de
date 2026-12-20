<?php

declare(strict_types=1);

namespace App\Map;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Serves OpenStreetMap tiles from our own server with a file cache, so the visitors' browsers never
 * contact a third party. Limited to Germany and a zoom range, to stay within the OSM tile usage
 * policy and to avoid being an open proxy.
 */
final readonly class TileProxy
{
    public const int MIN_ZOOM = 11;
    public const int MAX_ZOOM = 18;
    private const int MAX_AGE = 30 * 86_400;
    // Generous bounding box around Germany so every selected place lies inside
    private const float MIN_LATITUDE = 47.0;
    private const float MAX_LATITUDE = 55.2;
    private const float MIN_LONGITUDE = 5.5;
    private const float MAX_LONGITUDE = 15.5;

    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%app.map.tile_url%')]
        private string $tileUrl,
        #[Autowire('%app.map.user_agent%')]
        private string $userAgent,
        #[Autowire('%kernel.project_dir%/var/tiles')]
        private string $cacheDir,
        #[Autowire('%app.city.latitude%')]
        private float $latitude,
        #[Autowire('%app.city.longitude%')]
        private float $longitude,
        #[Autowire('%app.map.radius_km%')]
        private float $radiusKm,
    ) {}

    public function allowed(int $z, int $x, int $y): bool
    {
        if ($z < self::MIN_ZOOM || $z > self::MAX_ZOOM) {
            return false;
        }
        [$minX, $minY] = self::tile(self::MAX_LATITUDE, self::MIN_LONGITUDE, $z);
        [$maxX, $maxY] = self::tile(self::MIN_LATITUDE, self::MAX_LONGITUDE, $z);

        return $x >= $minX && $x <= $maxX && $y >= $minY && $y <= $maxY;
    }

    /**
     * @return string|null PNG bytes, null if the tile can neither be fetched nor served from cache
     */
    public function get(int $z, int $x, int $y): ?string
    {
        $file = sprintf('%s/%d/%d/%d.png', $this->cacheDir, $z, $x, $y);
        $cached = is_file($file) ? (string) file_get_contents($file) : null;
        $modified = null === $cached ? false : filemtime($file);
        if (null !== $cached && false !== $modified && $modified > (time() - self::MAX_AGE)) {
            return $cached;
        }

        try {
            $url = strtr($this->tileUrl, ['{z}' => (string) $z, '{x}' => (string) $x, '{y}' => (string) $y]);
            $png = $this->httpClient->request('GET', $url, [
                'headers' => ['User-Agent' => $this->userAgent],
                'timeout' => 10,
            ])->getContent();
        } catch (ExceptionInterface) {
            return $cached;
        }

        new Filesystem()->dumpFile($file, $png);

        return $png;
    }

    /**
     * @return array{int, int} tile x and y (slippy map)
     */
    public static function tile(float $latitude, float $longitude, int $z): array
    {
        $n = 2 ** $z;
        $lat = deg2rad($latitude);

        return [
            (int) floor((($longitude + 180) / 360) * $n),
            (int) floor(((1 - (log(tan($lat) + (1 / cos($lat))) / M_PI)) / 2) * $n),
        ];
    }
}
