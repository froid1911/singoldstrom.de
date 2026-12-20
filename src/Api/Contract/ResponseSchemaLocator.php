<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Finds the response component schema for an HTTP method, path and status without coupling the listener to the
 * contract's full document-building code.
 */
final class ResponseSchemaLocator
{
    public static function for(string $method, string $path, int $status): ?string
    {
        foreach (ApiContract::paths() as $template => $operations) {
            if (!self::matches($template, $path) || !is_array($operations)) {
                continue;
            }
            $methodName = strtolower($method);
            $operation = is_array($operations[$methodName] ?? null) ? $operations[$methodName] : null;
            if (!is_array($operation)) {
                return null;
            }
            $responses = is_array($operation['responses'] ?? null) ? $operation['responses'] : [];
            $response = $responses[(string) $status] ?? $responses['default'] ?? null;
            if (!is_array($response)) {
                return null;
            }
            $content = is_array($response['content'] ?? null) ? $response['content'] : [];
            foreach ($content as $media) {
                $ref = is_array($media['schema'] ?? null) ? $media['schema']['$ref'] ?? null : null;
                if (is_string($ref)) {
                    return substr($ref, (int) strrpos($ref, '/') + 1);
                }
            }

            return null;
        }

        return null;
    }

    private static function matches(string $template, string $path): bool
    {
        $parts = preg_split('/\{[^}]+\}/', $template);
        $parts = false === $parts ? [$template] : $parts;
        $quoted = array_map(static fn(string $part): string => preg_quote($part, '#'), $parts);

        return 1 === preg_match('#^' . implode('[^/]+', $quoted) . '$#', $path);
    }
}
