<?php

declare(strict_types=1);

namespace App\Estimation;

use App\Entity\Place;
use Symfony\Component\Clock\ClockInterface;

/**
 * One retry after a rate limit (429) or an overloaded service (503): the cron starts on the full quarter hour
 * together with many others, so the minute limit of the shared IP or the service itself is often exhausted.
 * The wait reaches into the next minute.
 */
final class ForecastRetry
{
    /**
     * @param array<string, PlaneOfArray> $planes
     *
     * @return array{array<string, array<int, float|null>>, ?int} series and the HTTP status that caused a retry
     */
    public static function fetch(
        OpenMeteoClient $client,
        ClockInterface $clock,
        int $retrySeconds,
        Place $place,
        array $planes,
        ?float $maxSeconds = null,
    ): array {
        try {
            return [$client->fetch($planes, $place->latitude, $place->longitude, maxSeconds: $maxSeconds), null];
        } catch (RetryableException $exception) {
            if ($retrySeconds <= 0) {
                throw $exception;
            }
            $clock->sleep($retrySeconds);

            return [$client->fetch($planes, $place->latitude, $place->longitude), $exception->getCode()];
        }
    }
}
