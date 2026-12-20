<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * Type and range checks for scalar application configuration values.
 */
final class ScalarConfigValidator
{
    /** @var list<string> */
    private const array STRINGS = [
        'app.city.name',
        'app.city.state',
        'app.city.municipality_key',
        'app.timezone',
        'app.plants.mastr_unit_url',
        'app.ev_share.endpoint',
        'app.estimation.satellite_model',
        'app.best_times.postal_code',
        'app.scenario.reference_file',
        'app.scenario.generated_directory',
        'app.review.directory',
        'app.review.generated_directory',
        'app.co2.source',
        'app.charging.download_page',
        'app.map.tile_url',
        'app.map.user_agent',
        'app.consumption.cache_directory',
        'app.consumption.berlin.endpoint',
        'app.consumption.komet.endpoint',
        'app.consumption.rlp.endpoint',
        'app.consumption.frankfurt.endpoint',
        'app.consumption.wuerzburg.endpoint',
        'app.consumption.stuttgart.endpoint',
        'app.consumption.hamburg.endpoint',
        'app.consumption.estimate.source_title',
        'app.consumption.estimate.source_url',
        'app.consumption.source_title',
        'app.consumption.source_url',
        'app.consumption.profile_file',
    ];

    /** @var array<string, array{0: ?float, 1: ?float}> */
    private const array FLOATS = [
        'app.city.latitude' => [-90.0, 90.0],
        'app.city.longitude' => [-180.0, 180.0],
        'app.mastr.max_deviation' => [0.0, 1.0],
        'app.mastr.min_kwp_for_coordinates' => [0.0, null],
        'app.estimation.performance_ratio' => [0.0, 1.0],
        'app.estimation.fallback_azimuth' => [-180.0, 180.0],
        'app.estimation.fallback_tilt' => [0.0, 90.0],
        'app.estimation.tracked_tilt' => [0.0, 90.0],
        'app.estimation.tracked_factor' => [0.0, null],
        'app.estimation.green_threshold' => [0.0, 1.0],
        'app.best_times.weight_renewable' => [0.0, null],
        'app.best_times.weight_price' => [0.0, null],
        'app.best_times.weight_pv' => [0.0, null],
        'app.market.min_priced_share' => [0.0, 1.0],
        'app.municipal.fallback_specific_yield' => [0.0, null],
        'app.scenario.round_trip_efficiency' => [0.0, 1.0],
        'app.charging.radius_km' => [0.0, null],
        'app.map.radius_km' => [0.0, null],
        'app.heat_pump.carnot_efficiency' => [0.0, 1.0],
        'app.heat_pump.flow_temp_floor' => [0.0, null],
        'app.heat_pump.flow_temp_radiator' => [0.0, null],
        'app.heat_pump.max_cop' => [0.0, null],
        'app.heat_pump.indoor_temp' => [0.0, null],
        'app.heat_pump.heating_limit' => [0.0, null],
        'app.consumption.households_mwh' => [0.0, null],
        'app.consumption.commercial_mwh' => [0.0, null],
        'app.consumption.municipal_mwh' => [0.0, null],
        'app.consumption.commercial_band_share' => [0.0, 1.0],
        'app.consumption.report_renewable_share' => [0.0, 1.0],
        'app.consumption.estimate.household_share' => [0.0, 1.0],
        'app.consumption.estimate.commercial_share' => [0.0, 1.0],
        'app.consumption.estimate.municipal_share' => [0.0, 1.0],
    ];

    /** @var array<string, array{0: int, 1: ?int}> */
    private const array INTEGERS = [
        'app.mastr.ticker_min_group' => [1, null],
        'app.estimation.retry_seconds' => [0, null],
        'app.best_times.window_hours' => [1, null],
        'app.best_times.publish_hour' => [0, 23],
        'app.best_times.refresh_hours' => [0, null],
        'app.best_times.stale_hour' => [0, 23],
        'app.best_times.retention_days' => [1, null],
        'app.market.recompute_days' => [0, null],
        'app.daily.recompute_days' => [0, null],
        'app.daily.max_rebuild_days' => [1, null],
        'app.review.build_from_day' => [1, 31],
        'app.monitoring.max_cron_age_minutes' => [1, null],
        'app.status.cron_warn_minutes' => [0, null],
        'app.status.import_warn_days' => [1, null],
        'app.status.weather_warn_minutes' => [0, null],
        'app.status.weather_error_minutes' => [0, null],
        'app.weather.interval_minutes' => [1, null],
        'app.consumption.berlin.max_age_days' => [0, null],
        'app.consumption.komet.max_age_days' => [0, null],
        'app.consumption.rlp.max_age_days' => [0, null],
        'app.consumption.frankfurt.max_age_days' => [0, null],
        'app.consumption.wuerzburg.max_age_days' => [0, null],
        'app.consumption.stuttgart.max_age_days' => [0, null],
        'app.consumption.hamburg.max_age_days' => [0, null],
        'app.consumption.data_year' => [1900, null],
        'app.consumption.estimate.kwh_per_capita' => [1, null],
        'app.consumption.estimate.data_year' => [1900, null],
        'app.ev_share.max_age_days' => [1, null],
    ];

    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        foreach (self::STRINGS as $key) {
            if (!is_string($parameters[$key] ?? null)) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" must be a string.', $key));
            }
        }
        if (!is_bool($parameters['app.plants.show_organisations'] ?? null)) {
            throw new InvalidArgumentException('Parameter "app.plants.show_organisations" must be a boolean.');
        }
        self::validateFloats($parameters);
        self::validateIntegers($parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateFloats(array $parameters): void
    {
        foreach (self::FLOATS as $key => [$min, $max]) {
            $value = $parameters[$key] ?? null;
            if (!is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" must be numeric.', $key));
            }
            $number = (float) $value;
            if (null !== $min && $number < $min || null !== $max && $number > $max) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" is outside its allowed range.', $key));
            }
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function validateIntegers(array $parameters): void
    {
        foreach (self::INTEGERS as $key => [$min, $max]) {
            $value = $parameters[$key] ?? null;
            if (!is_int($value) || null !== $min && $value < $min || null !== $max && $value > $max) {
                throw new InvalidArgumentException(sprintf('Parameter "%s" is not a valid integer.', $key));
            }
        }
    }
}
