<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use PHPUnit\Framework\TestCase;

/**
 * Shape of the public OpenAPI document: every documented operation has a summary, a schema and an example.
 */
final class OpenApiShapeTest extends TestCase
{
    /**
     * @return array<string, array<string, mixed>>
     */
    private static function paths(): array
    {
        /** @var array<string, mixed> $spec */
        $spec = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../config/openapi.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        /** @var array<string, array<string, mixed>> */
        return is_array($spec['paths'] ?? null) ? $spec['paths'] : [];
    }

    public function testEveryPathHasSummaryAnswerAndExample(): void
    {
        foreach (self::paths() as $path => $item) {
            static::assertNotSame([], $item, $path);
            foreach ($item as $method => $operation) {
                $this->assertOperation($path, $method, $operation);
            }
        }
    }

    private function assertOperation(string $path, string $method, mixed $operation): void
    {
        static::assertContains($method, ['get', 'post'], $path);
        static::assertIsArray($operation);
        static::assertIsString($operation['summary'] ?? null, $path . ' ' . $method);
        static::assertNotSame('', $operation['summary'], $path . ' ' . $method);
        static::assertIsArray($operation['responses'] ?? null, $path);
        static::assertIsArray($operation['responses']['200'] ?? null, $path);
        $content = $operation['responses']['200']['content'] ?? null;
        static::assertIsArray($content, $path);
        static::assertNotSame([], $content, $path);
        foreach ($content as $type => $media) {
            static::assertIsArray($media);
            static::assertArrayHasKey('schema', $media, $path . ' ' . $type);
            static::assertArrayHasKey('example', $media, $path . ' ' . $type);
        }
        preg_match_all('/\{(\w+)\}/', $path, $matches);
        $declared = [];
        foreach (is_array($operation['parameters'] ?? null) ? $operation['parameters'] : [] as $parameter) {
            if (is_array($parameter) && is_string($parameter['name'] ?? null)) {
                $declared[$parameter['name']] = $parameter['in'] ?? null;
            }
        }
        foreach ($matches[1] as $name) {
            static::assertSame('path', $declared[$name] ?? null, $path . ' ' . $name);
        }
    }
}
