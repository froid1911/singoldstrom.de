<?php

declare(strict_types=1);

namespace App\Scenario;

use App\Consumption\ConsumptionData;
use App\Entity\OrientationBucket;
use App\Entity\Place;
use App\Repository\OrientationBucketRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Builds and caches a per-place reference year on first use. The hourly PV shape uses the place's orientation buckets
 * and Open-Meteo archive at its coordinates; the consumption shape is normalised to BASELINE_MWH so the client can
 * scale it to an annual consumption entered for the city. Default place keeps using the checked-in reference file.
 */
final readonly class PlaceReferenceYear
{
    public const float BASELINE_MWH = 1000.0;

    public function __construct(
        private ReferenceYearBuilder $builder,
        private OrientationBucketRepository $buckets,
        private LoggerInterface $logger,
        #[Autowire('%app.scenario.generated_directory%')]
        private string $directory,
    ) {}

    /**
     * @return array{year: int, pvPerKwp: list<float>, consumptionKw: list<float>}|null
     */
    public function load(Place $place, int $year, ?ConsumptionData $consumption = null): ?array
    {
        if ($place->isDefault) {
            return null;
        }
        $buckets = $this->buckets->findAllForPlace($place);
        if ([] === $buckets) {
            return null;
        }
        $fingerprint = self::fingerprint($place, $buckets, $consumption);
        $path = $this->path($place, $year);
        $cached = is_file($path) ? $this->read($path, $year) : null;
        if (null !== $cached && null !== $cached['fingerprint'] && hash_equals($fingerprint, $cached['fingerprint'])) {
            return self::result($cached['year'], $cached['pvPerKwp'], $cached['consumptionKw']);
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            $this->logger->warning('Scenario cache directory cannot be created: {directory}', [
                'directory' => $this->directory,
            ]);

            return null;
        }
        $handle = fopen($path . '.lock', 'c');
        if (false === $handle) {
            return null;
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                return null;
            }
            $cached = is_file($path) ? $this->read($path, $year) : null;
            if (
                null !== $cached
                && null !== $cached['fingerprint']
                && hash_equals($fingerprint, $cached['fingerprint'])
            ) {
                return self::result($cached['year'], $cached['pvPerKwp'], $cached['consumptionKw']);
            }
            $data = $this->builder->build($year, $place, self::BASELINE_MWH, $consumption);
            $data['fingerprint'] = $fingerprint;
            $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
            file_put_contents($temporary, json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION) . "\n");
            rename($temporary, $path);

            return self::result($data['year'], $data['pvPerKwp'], $data['consumptionKw']);
        } catch (Throwable $exception) {
            $this->logger->warning('Scenario reference year for {place} failed: {message}', [
                'place' => $place->plz,
                'message' => $exception->getMessage(),
            ]);

            return null;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function path(Place $place, int $year): string
    {
        $key = ($place->isArea() ? 'area-' : 'plz-') . $place->plz;

        return sprintf('%s/reference-%d-%s.json', $this->directory, $year, $key);
    }

    /**
     * @return array{year: int, pvPerKwp: list<float>, consumptionKw: list<float>, fingerprint: ?string}|null
     */
    private function read(string $path, int $year): ?array
    {
        $data = new ReferenceYear($path)->load();
        if (null === $data || $data['year'] !== $year) {
            return null;
        }
        $raw = json_decode((string) file_get_contents($path), true);
        $fingerprint = is_array($raw) && is_string($raw['fingerprint'] ?? null) ? $raw['fingerprint'] : null;

        return [...$data, 'fingerprint' => $fingerprint];
    }

    /**
     * @param list<float> $pvPerKwp
     * @param list<float> $consumptionKw
     *
     * @return array{year: int, pvPerKwp: list<float>, consumptionKw: list<float>}
     */
    private static function result(int $year, array $pvPerKwp, array $consumptionKw): array
    {
        return [
            'year' => $year,
            'pvPerKwp' => $pvPerKwp,
            'consumptionKw' => $consumptionKw,
        ];
    }

    /**
     * @param list<OrientationBucket> $buckets
     */
    private static function fingerprint(Place $place, array $buckets, ?ConsumptionData $consumption): string
    {
        $bucketData = array_map(static fn(OrientationBucket $bucket): array => [
            'azimuth' => $bucket->azimuthDeg,
            'tilt' => $bucket->tiltDeg,
            'factor' => $bucket->factor,
            'kwp' => $bucket->totalKwp,
            'units' => $bucket->unitCount,
        ], $buckets);
        usort(
            $bucketData,
            static fn(array $a, array $b): int => (
                [$a['azimuth'], $a['tilt'], $a['factor']] <=> [$b['azimuth'], $b['tilt'], $b['factor']]
            ),
        );
        $consumptionData = null === $consumption
            ? null
            : [
                'source' => $consumption->sourceKey,
                'households' => $consumption->householdsMwh,
                'commercial' => $consumption->commercialMwh,
                'municipal' => $consumption->municipalMwh,
                'state' => $consumption->state,
                'assumptionDay' => $consumption->assumptionDay,
            ];

        return hash('sha256', serialize([
            'lat' => $place->latitude,
            'lon' => $place->longitude,
            'buckets' => $bucketData,
            'consumption' => $consumptionData,
        ]));
    }
}
