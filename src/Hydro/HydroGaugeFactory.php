<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Api\LocalTime;
use App\Entity\HydroGauge;
use App\Entity\HydroUnit;
use App\Entity\Place;
use App\Repository\HydroGaugeRepository;
use App\Repository\RiverFlowRepository;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Discovers and stores the gauge for one hydropower unit: nearest PEGELONLINE Q station, otherwise GloFAS fallback.
 */
final readonly class HydroGaugeFactory
{
    public function __construct(
        private HydroConfig $config,
        private HydroGaugeRepository $gauges,
        private RiverFlowRepository $flows,
        private PegelOnlineClient $pegel,
        private GlofasClient $glofas,
        private SampleDesignFlowCalibrator $calibrator,
        private ClockInterface $clock,
        private LocalTime $time,
        #[Autowire('%app.hydro.national_radius_km%')]
        private float $radiusKm,
        #[Autowire('%app.hydro.pegelonline_history_days%')]
        private int $pegelHistoryDays,
        #[Autowire('%app.hydro.flood_history_days%')]
        private int $floodHistoryDays,
        private LoggerInterface $logger,
    ) {}

    public function resolve(HydroUnit $unit, Place $place): ?string
    {
        $station = $this->nearestStation($unit->latitude ?? $place->latitude, $unit->longitude ?? $place->longitude);
        if (null !== $station) {
            $existing = $this->gauges->findByKey('pegelonline:' . $station->uuid);
            if (null !== $existing) {
                return $existing->gaugeKey;
            }

            return $this->createPegelGauge($station);
        }

        return $this->createGlofasGauge($place);
    }

    private function nearestStation(float $latitude, float $longitude): ?PegelStation
    {
        try {
            return $this->pegel->stationsNear($latitude, $longitude, $this->radiusKm)[0] ?? null;
        } catch (Throwable $exception) {
            $this->logger->warning('PEGELONLINE station lookup failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function createPegelGauge(PegelStation $station): ?string
    {
        $now = $this->clock->now();
        $flows = [];
        try {
            $flows = $this->pegel->measurements(
                $station->uuid,
                $now->modify(sprintf('-%d days', $this->pegelHistoryDays)),
            );
        } catch (Throwable $exception) {
            // Metadata is still useful; the next cron retries the measurements.
            $this->logger->warning('PEGELONLINE history for {station} failed: {message}', [
                'station' => $station->uuid,
                'message' => $exception->getMessage(),
            ]);
        }
        $key = 'pegelonline:' . $station->uuid;
        $gauge = new HydroGauge(
            $key,
            HydroGauge::SOURCE_PEGELONLINE,
            $station->uuid,
            $station->name,
            $station->river,
            $now,
        );
        $gauge->locate($station->latitude, $station->longitude);
        $gauge->calibrate($this->designFlow(self::dailyMeans($flows)));
        $this->gauges->save($gauge);
        if ([] !== $flows) {
            $this->flows->upsert($key, $flows);
        }

        return $key;
    }

    private function createGlofasGauge(Place $place): ?string
    {
        $key = 'glofas:' . ($place->id ?? $place->plz);
        $existing = $this->gauges->findByKey($key);
        if (null !== $existing) {
            return $existing->gaugeKey;
        }
        $now = $this->clock->now();
        try {
            $daily = $this->glofas->daily(
                $place->latitude,
                $place->longitude,
                $now->modify(sprintf('-%d days', $this->floodHistoryDays)),
                $now->setTimezone(new DateTimeZone('UTC')),
            );
        } catch (Throwable $exception) {
            $this->logger->warning('GloFAS history failed: {message}', ['message' => $exception->getMessage()]);

            return null;
        }
        $gauge = new HydroGauge(
            $key,
            HydroGauge::SOURCE_GLOFAS,
            $place->plz,
            sprintf('GloFAS-Modell bei %s', $place->displayName()),
            'Gewässer bei ' . $place->displayName(),
            $now,
        );
        $gauge->locate($place->latitude, $place->longitude);
        $gauge->calibrate($this->designFlow($daily));
        $gauge->resolution(HydroGauge::RESOLUTION_DAILY);
        $this->gauges->save($gauge);
        $this->flows->upsert($key, self::dailyTimestamps($daily));

        return $key;
    }

    /**
     * @param array<int, float> $flows timestamp => m³/s
     *
     * @return array<string, float>
     */
    private function dailyMeans(array $flows): array
    {
        $days = [];
        foreach ($flows as $timestamp => $flow) {
            $date = new DateTimeImmutable('@' . $timestamp)
                ->setTimezone($this->time->zone)
                ->format('Y-m-d');
            $days[$date][] = $flow;
        }
        $daily = [];
        foreach ($days as $date => $values) {
            $daily[$date] = array_sum($values) / count($values);
        }
        ksort($daily);

        return $daily;
    }

    /**
     * @param array<string, float> $daily
     *
     * @return array<int, float>
     */
    private static function dailyTimestamps(array $daily): array
    {
        $utc = new DateTimeZone('UTC');
        $rows = [];
        foreach ($daily as $date => $flow) {
            $at = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $utc);
            if (false !== $at) {
                $rows[$at->getTimestamp()] = $flow;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, float> $daily
     */
    private function designFlow(array $daily): ?float
    {
        if ([] === $daily) {
            return null;
        }
        try {
            return $this->calibrator->calibrate($daily, (float) $this->config->fullLoadHours);
        } catch (Throwable) {
            return null;
        }
    }
}
