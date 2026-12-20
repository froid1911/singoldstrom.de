<?php

declare(strict_types=1);

namespace App\Consumption;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Estimated electricity consumption of the city per quarter hour (kW).
 *
 * Households follow H25 with the BDEW dynamisation, municipal consumption and the G25 share of commerce follow
 * G25, the band share of commerce is constant. Each profile is normalised per calendar year, so a year always
 * sums to the configured annual consumption.
 */
final class ConsumptionEstimator
{
    private const float NORMALIZED_TO = 1_000_000.0;

    private readonly DateTimeZone $zone;

    /** @var array<string, float> "profile/year" => factor that turns raw profile kWh into kWh per 1 kWh/a */
    private array $normalisation = [];

    /** @var array<string, float> "profile/month/daytype" => sum of the 96 quarter hour values */
    private array $daySums = [];

    public function __construct(
        private readonly LoadProfiles $profiles,
        private readonly DayTypeResolver $dayTypes,
        #[Autowire('%app.consumption.households_mwh%')]
        private readonly float $householdsMwh,
        #[Autowire('%app.consumption.commercial_mwh%')]
        private readonly float $commercialMwh,
        #[Autowire('%app.consumption.municipal_mwh%')]
        private readonly float $municipalMwh,
        #[Autowire('%app.consumption.commercial_band_share%')]
        private readonly float $commercialBandShare,
        #[Autowire('%app.timezone%')]
        string $timezone,
        #[Autowire('%app.city.state%')]
        private readonly string $defaultState = 'Bayern',
    ) {
        $this->zone = new DateTimeZone($timezone);
    }

    public function annualMwh(): float
    {
        return $this->householdsMwh + $this->commercialMwh + $this->municipalMwh;
    }

    /**
     * @param DateTimeImmutable $timestamp end of the quarter hour (the value covers the 15 minutes before)
     */
    public function kw(DateTimeImmutable $timestamp): float
    {
        return $this->calculate(
            $this->householdsMwh,
            $this->commercialMwh,
            $this->municipalMwh,
            $this->commercialBandShare,
            $timestamp,
            $this->defaultState,
            'Bayern' === $this->defaultState,
        );
    }

    /**
     * @param DateTimeImmutable $timestamp end of the quarter hour (the value covers the 15 minutes before)
     */
    public function kwFor(ConsumptionData $data, DateTimeImmutable $timestamp): float
    {
        return $this->calculate(
            $data->householdsMwh,
            $data->commercialMwh,
            $data->municipalMwh,
            $data->commercialBandShare ?? $this->commercialBandShare,
            $timestamp,
            $data->state,
            $data->assumptionDay,
        );
    }

    private function calculate(
        float $householdsMwh,
        float $commercialMwh,
        float $municipalMwh,
        float $commercialBandShare,
        DateTimeImmutable $timestamp,
        ?string $state,
        bool $bavarianAssumption,
    ): float {
        $local = $timestamp->modify('-15 minutes')->setTimezone($this->zone);
        $year = (int) $local->format('Y');
        $slot = ((int) $local->format('G') * 4) + intdiv((int) $local->format('i'), 15);

        $households = $this->share('H25', $local, $slot, $state, $bavarianAssumption) * $householdsMwh;
        $g25Mwh = $municipalMwh + ($commercialMwh * (1 - $commercialBandShare));
        $commercial = $this->share('G25', $local, $slot, $state, $bavarianAssumption) * $g25Mwh;
        $days = (int) new DateTimeImmutable(sprintf('%d-12-31', $year))->format('z') + 1;
        $band = ($commercialMwh * $commercialBandShare) / ($days * 96);

        // MWh per quarter hour → kW
        return ($households + $commercial + $band) * 1000 * 4;
    }

    /** Share of the annual consumption that falls into this quarter hour */
    private function share(
        string $profile,
        DateTimeImmutable $local,
        int $slot,
        ?string $state,
        bool $bavarianAssumption,
    ): float {
        return (
            $this->raw($profile, $local, $slot, $state, $bavarianAssumption)
            * $this->normalisation($profile, (int) $local->format('Y'), $state, $bavarianAssumption)
        );
    }

    private function raw(
        string $profile,
        DateTimeImmutable $local,
        int $slot,
        ?string $state,
        bool $bavarianAssumption,
    ): float {
        $value = $this->profiles->value(
            $profile,
            (int) $local->format('n'),
            $this->dayTypes->resolve($local, $state, $bavarianAssumption),
            $slot,
        );

        return $value * $this->dynamisation($profile, (int) $local->format('z') + 1);
    }

    /** BDEW dynamisation of H25 for the day of the year (1-based); 1.0 for every other profile */
    private function dynamisation(string $profile, int $t): float
    {
        if ('H25' !== $profile) {
            return 1.0;
        }

        return (-3.92e-10 * ($t ** 4)) + (3.2e-7 * ($t ** 3)) - (7.02e-5 * ($t ** 2)) + (2.1e-3 * $t) + 1.24;
    }

    /** Sum of the 96 profile values of one month and day type; computed once per combination */
    private function daySum(string $profile, int $month, DayType $type): float
    {
        $key = $profile . '/' . $month . '/' . $type->value;
        $cached = $this->daySums[$key] ?? null;
        if (null !== $cached) {
            return $cached;
        }
        $sum = 0.0;
        for ($slot = 0; $slot < 96; ++$slot) {
            $sum += $this->profiles->value($profile, $month, $type, $slot);
        }

        return $this->daySums[$key] = $sum;
    }

    /** 1 / (sum of all raw quarter hour values of the year); computed once per profile and year */
    private function normalisation(string $profile, int $year, ?string $state, bool $bavarianAssumption): float
    {
        $key = $profile . '/' . $year . '/' . ($state ?? '') . '/' . ($bavarianAssumption ? '1' : '0');
        $cached = $this->normalisation[$key] ?? null;
        if (null !== $cached) {
            return $cached;
        }

        $sum = 0.0;
        $day = new DateTimeImmutable(sprintf('%d-01-01', $year), $this->zone);
        while ((int) $day->format('Y') === $year) {
            $sum +=
                $this->daySum(
                    $profile,
                    (int) $day->format('n'),
                    $this->dayTypes->resolve($day, $state, $bavarianAssumption),
                ) * $this->dynamisation($profile, (int) $day->format('z') + 1);
            $day = $day->modify('+1 day');
        }

        return $this->normalisation[$key] = $sum > 0 ? 1 / $sum : 1 / self::NORMALIZED_TO;
    }
}
