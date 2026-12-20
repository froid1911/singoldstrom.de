<?php

declare(strict_types=1);

namespace App\Place;

use RuntimeException;

/**
 * The geocoder could not be reached or answered with an unexpected payload.
 */
final class GeocodingFailed extends RuntimeException {}
