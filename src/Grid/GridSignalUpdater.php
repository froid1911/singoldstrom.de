<?php

declare(strict_types=1);

namespace App\Grid;

use App\Api\LocalTime;
use App\Entity\GridSignal;
use App\Entity\Place;
use App\Repository\GridSignalRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;

/**
 * Runs inside the 15-minute irradiance cron and fetches Energy-Charts only when due: no data yet, the last fetch is
 * older than refresh_hours, or it is after publish_hour and tomorrow has no price yet. Three requests per fetch; the
 * traffic light may fail on its own without losing prices and shares. Days missing in the price history (heatmap on
 * /netz) are loaded with one extra request, which may fail on its own as well.
 */
final readonly class GridSignalUpdater
{
    public function __construct(
        private GridSignalRepository $signals,
        private EnergyChartsClient $client,
        private EntityManagerInterface $entityManager,
        private LocalTime $time,
        #[Autowire('%app.best_times.publish_hour%')]
        private int $publishHour,
        #[Autowire('%app.best_times.refresh_hours%')]
        private int $refreshHours,
        #[Autowire('%app.best_times.retention_days%')]
        private int $retentionDays,
        #[Autowire('%app.grid.price_history_days%')]
        private int $historyDays,
    ) {}

    /**
     * @return string suffix for the run message, empty if nothing was due
     */
    public function updateIfDue(Place $place): string
    {
        if (!$this->isDue($place)) {
            return '';
        }

        try {
            $trafficLightError = $this->update($place);
        } catch (HttpClientException|RuntimeException $exception) {
            return 'grid signals failed: ' . $exception->getMessage();
        }
        $message = null === $trafficLightError
            ? 'grid signals updated'
            : 'grid signals updated, traffic light failed: ' . $trafficLightError;

        try {
            $this->loadMissingHistory($place);
        } catch (HttpClientException|RuntimeException $exception) {
            $message .= ', price history failed: ' . $exception->getMessage();
        }

        return $message;
    }

    public function isDue(Place $place): bool
    {
        $now = $this->time->now();
        $latest = $this->signals->findLatestFetchedAt($place);
        if (null === $latest || ($now->getTimestamp() - $latest->getTimestamp()) >= ($this->refreshHours * 3600)) {
            return true;
        }

        [$from, $to] = $this->time->dayRange($this->time->today()->modify('+1 day'));

        return (int) $now->format('G') >= $this->publishHour && !$this->signals->hasPriceBetween($place, $from, $to);
    }

    /**
     * @return string|null error of the traffic light request, null on success
     */
    private function update(Place $place): ?string
    {
        $today = $this->time->today();
        // Date-only bounds may be read as UTC or as exclusive: one day of margin on each side covers both local days
        $prices = $this->client->prices($today->modify('-1 day'), $today->modify('+2 days'));
        $shares = $this->client->renewableShares();
        // The traffic light is extra information: its failure must not cost the prices and shares. Regions have no
        // single postal code, so only price and renewable share are fetched for them.
        $lights = [];
        $trafficLightError = null;
        if (1 === preg_match('/^\d{5}$/', $place->plz)) {
            try {
                $lights = $this->client->trafficLights($place->plz);
            } catch (HttpClientException|RuntimeException $exception) {
                $trafficLightError = $exception->getMessage();
            }
        }
        $timestamps = array_keys($prices + $shares + $lights);
        if ([] === $timestamps) {
            throw new RuntimeException('Energy-Charts returned no values');
        }

        $now = $this->store($place, $prices, $shares, $lights);
        $this->signals->deleteBefore($place, $now->modify(sprintf('-%d days', $this->retentionDays)));

        return $trafficLightError;
    }

    /**
     * One request for the whole window if any local day before today has no price at all.
     */
    private function loadMissingHistory(Place $place): void
    {
        $today = $this->time->today();
        $first = $today->modify(sprintf('-%d days', $this->historyDays));
        [$from] = $this->time->dayRange($first);
        [$to] = $this->time->dayRange($today);
        $priced = [];
        foreach ($this->signals->findPricedBetween($place, $from, $to) as $signal) {
            $priced[$signal->timestamp->setTimezone($this->time->zone)->format('Y-m-d')] = true;
        }
        if (count($priced) >= $this->historyDays) {
            return;
        }

        $prices = $this->client->prices($first->modify('-1 day'), $today);
        if ([] !== $prices) {
            $this->store($place, $prices, [], []);
        }
    }

    /**
     * @param array<int, float> $prices
     * @param array<int, float> $shares
     * @param array<int, int> $lights
     *
     * @return DateTimeImmutable the fetch time written to the signals
     */
    private function store(Place $place, array $prices, array $shares, array $lights): DateTimeImmutable
    {
        $timestamps = array_keys($prices + $shares + $lights);
        // Stored like every other timestamp: UTC wall time in a zone-less DATETIME column
        $now = $this->time->now()->setTimezone(new DateTimeZone('UTC'));
        $existing = $this->signals->findIndexedBetween(
            $place,
            new DateTimeImmutable('@' . min($timestamps)),
            new DateTimeImmutable('@' . (max($timestamps) + 1)),
        );
        foreach ($timestamps as $timestamp) {
            $signal = $existing[$timestamp] ?? null;
            if (null === $signal) {
                $signal = new GridSignal(new DateTimeImmutable('@' . $timestamp), $now, $place);
                $this->entityManager->persist($signal);
            }
            $price = $prices[$timestamp] ?? null;
            if (null !== $price) {
                $signal->recordPrice($price, $now);
            }
            $share = $shares[$timestamp] ?? null;
            if (null !== $share) {
                $signal->recordRenewableShare($share, $now);
            }
            $light = $lights[$timestamp] ?? null;
            if (null !== $light) {
                $signal->recordTrafficLight($light, $now);
            }
        }
        $this->entityManager->flush();

        return $now;
    }
}
