<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Wraps a request body into a readable stream, transparently inflating gzip content.
 */
final class BodyStream
{
    /**
     * @return resource|false
     */
    public static function open(string $body, bool $gzip)
    {
        $handle = fopen('php://temp/maxmemory:' . (16 * 1024 * 1024), 'w+b');
        if (false === $handle) {
            return false;
        }
        fwrite($handle, $body);
        rewind($handle);
        match ($gzip) {
            true => stream_filter_append($handle, 'zlib.inflate', STREAM_FILTER_READ, ['window' => 31]),
            false => null,
        };

        return $handle;
    }
}
