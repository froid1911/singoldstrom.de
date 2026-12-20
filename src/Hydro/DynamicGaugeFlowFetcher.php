<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Entity\HydroGauge;
use App\Repository\HydroGaugeRepository;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Fetches the latest values of dynamically discovered PEGELONLINE and GloFAS gauges for the river flow cron.
 */
final readonly class DynamicGaugeFlowFetcher
{
    public function __construct(
        private HydroGaugeRepository $gauges,
        private PegelOnlineClient $pegel,
        private GlofasClient $glofas,
    ) {}

    /**
     * @param list<string> $failed
     *
     * @return array<string, array<int, float>> gauge key => timestamp => m³/s
     */
    public function fetch(DateTimeImmutable $now, array &$failed = []): array
    {
        $result = [];
        foreach ($this->gauges->findAllOrdered() as $gauge) {
            try {
                $flows = match ($gauge->source) {
                    HydroGauge::SOURCE_PEGELONLINE => $this->pegel->measurements(
                        $gauge->externalId,
                        $now->modify('-1 day'),
                    ),
                    HydroGauge::SOURCE_GLOFAS => $this->glofasFlows($gauge, $now),
                    default => [],
                };
                if ([] !== $flows) {
                    $result[$gauge->gaugeKey] = $flows;
                }
            } catch (Throwable $exception) {
                $failed[] = $gauge->gaugeKey . ': ' . $exception->getMessage();
            }
        }

        return $result;
    }

    /**
     * @return array<int, float>
     */
    private function glofasFlows(HydroGauge $gauge, DateTimeImmutable $now): array
    {
        if (null === $gauge->latitude || null === $gauge->longitude) {
            return [];
        }
        $utc = new DateTimeZone('UTC');
        $today = $now->setTimezone($utc)->setTime(0, 0);
        $daily = $this->glofas->daily($gauge->latitude, $gauge->longitude, $today->modify('-1 day'), $today);
        $rows = [];
        foreach ($daily as $date => $flow) {
            $at = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $utc);
            if (false !== $at) {
                $rows[$at->getTimestamp()] = $flow;
            }
        }

        return $rows;
    }
}
