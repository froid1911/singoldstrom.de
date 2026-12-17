<?php

declare(strict_types=1);

namespace App\DataFixtures;

/**
 * Rough clear-sky irradiance on a tilted plane, only for local development without Open-Meteo.
 * Sun position after the NOAA approximation; not used in production.
 */
final class ClearSkyIrradiance
{
    public static function gti(
        int $timestamp,
        float $latitude,
        float $longitude,
        int $azimuth,
        int $tilt,
        float $clearness = 1.0,
    ): float {
        $dayOfYear = (int) gmdate('z', $timestamp) + 1;
        $hours = (int) gmdate('G', $timestamp) + ((int) gmdate('i', $timestamp) / 60);
        $gamma = ((2 * M_PI) / 365) * ($dayOfYear - 1 + (($hours - 12) / 24));
        $declination =
            0.006918 - (0.399912 * cos($gamma)) + (0.070257 * sin($gamma)) - (0.006758 * cos(2 * $gamma))
            + (0.000907 * sin(2 * $gamma));
        $equationOfTime =
            229.18
            * (
                0.000075 + (0.001868 * cos($gamma)) - (0.032077 * sin($gamma)) - (0.014615 * cos(2 * $gamma))
                - (0.040849 * sin(2 * $gamma))
            );
        $solarMinutes = ($hours * 60) + $equationOfTime + (4 * $longitude);
        $hourAngle = deg2rad(($solarMinutes / 4) - 180);
        $lat = deg2rad($latitude);

        $sinElevation = (sin($lat) * sin($declination)) + (cos($lat) * cos($declination) * cos($hourAngle));
        if ($sinElevation <= 0.0) {
            return 0.0;
        }
        $elevation = asin($sinElevation);
        // Sun azimuth in Open-Meteo convention (0 = south, negative = east)
        $sunAzimuth = atan2(sin($hourAngle), (cos($hourAngle) * sin($lat)) - (tan($declination) * cos($lat)));

        $direct = 1000 * (0.7 ** (1 / max($sinElevation, 0.05)) ** 0.678);
        $tiltRad = deg2rad($tilt);
        $cosIncidence =
            ($sinElevation * cos($tiltRad)) + (cos($elevation) * sin($tiltRad) * cos($sunAzimuth - deg2rad($azimuth)));
        $diffuse = (0.1 * $direct * (1 + cos($tiltRad))) / 2;

        return round($clearness * (max(0.0, $direct * $cosIncidence) + $diffuse), 1);
    }
}
