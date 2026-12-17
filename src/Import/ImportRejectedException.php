<?php

declare(strict_types=1);

namespace App\Import;

use RuntimeException;

/**
 * The payload was rejected (invalid data or plausibility check failed). Nothing was written.
 */
final class ImportRejectedException extends RuntimeException {}
