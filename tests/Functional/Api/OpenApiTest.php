<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use Symfony\Component\Routing\RouterInterface;

/**
 * config/openapi.json is maintained by hand: these tests keep it in step with the routes.
 */
final class OpenApiTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function spec(): array
    {
        /** @var array<string, mixed> */
        return json_decode(
            (string) file_get_contents(__DIR__ . '/../../../config/openapi.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function paths(): array
    {
        $paths = self::spec()['paths'] ?? null;
        static::assertIsArray($paths);

        /** @var array<string, array<string, mixed>> */
        return $paths;
    }

    public function testEveryPublicRouteIsDocumented(): void
    {
        static::bootKernel();
        $router = static::getContainer()->get('router');
        static::assertInstanceOf(RouterInterface::class, $router);
        $routes = [];
        foreach ($router->getRouteCollection() as $route) {
            $path = $route->getPath();
            if (str_starts_with($path, '/api/') && !str_starts_with($path, '/api/internal')) {
                $routes[] = $path;
            }
        }
        $documented = array_keys(self::paths());
        sort($documented);
        sort($routes);

        static::assertSame($routes, $documented);
    }

    public function testTheSpecIsServed(): void
    {
        $this->client = static::createClient();
        $spec = $this->get('/api/openapi.json');

        static::assertResponseHeaderSame('Cache-Control', 'max-age=3600, public');
        static::assertResponseHeaderSame('Content-Type', 'application/json');
        static::assertIsString($spec['openapi']);
        static::assertStringStartsWith('3.1', $spec['openapi']);
        static::assertIsArray($spec['info']);
        static::assertSame('Singoldstrom API', $spec['info']['title']);
        static::assertSame([['url' => 'https://singoldstrom.de']], $spec['servers']);
        static::assertSame(self::spec(), $spec);
    }

    public function testInternalEndpointsAreNotPartOfIt(): void
    {
        static::assertStringNotContainsString(
            '/api/internal',
            (string) file_get_contents(__DIR__ . '/../../../config/openapi.json'),
        );
    }
}
