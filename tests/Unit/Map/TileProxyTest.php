<?php

declare(strict_types=1);

namespace App\Tests\Unit\Map;

use App\Map\TileProxy;
use Override;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class TileProxyTest extends TestCase
{
    private string $dir;

    #[Override]
    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/tiles-' . uniqid();
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->dir);
    }

    private function proxy(MockHttpClient $client): TileProxy
    {
        return new TileProxy(
            $client,
            'https://tiles.example/{z}/{x}/{y}.png',
            'Test/1.0',
            $this->dir,
            48.1789,
            10.7578,
            8.0,
        );
    }

    public function testOnlyGermanTilesAreAllowed(): void
    {
        $proxy = $this->proxy(new MockHttpClient());
        [$x, $y] = TileProxy::tile(48.1789, 10.7578, 14);

        static::assertTrue($proxy->allowed(14, $x, $y));
        static::assertFalse($proxy->allowed(10, 0, 0));
        static::assertFalse($proxy->allowed(19, $x, $y));
        // Berlin is inside Germany and therefore allowed; New York is outside
        [$bx, $by] = TileProxy::tile(52.52, 13.405, 14);
        static::assertTrue($proxy->allowed(14, $bx, $by));
        // The map starts at zoom 10 for cities and can zoom out to 7 for federal states/Germany.
        [$berlinX, $berlinY] = TileProxy::tile(52.52, 13.405, 10);
        static::assertTrue($proxy->allowed(10, $berlinX, $berlinY));
        [$germanyX, $germanyY] = TileProxy::tile(51.1, 10.4, 7);
        static::assertTrue($proxy->allowed(7, $germanyX, $germanyY));
        [$nx, $ny] = TileProxy::tile(40.7128, -74.006, 14);
        static::assertFalse($proxy->allowed(14, $nx, $ny));
        static::assertFalse($proxy->allowed(14, $x + 5000, $y));
    }

    public function testFetchesWithUserAgentAndCaches(): void
    {
        $requests = [];
        $client = new MockHttpClient(static function (string $_method, string $url, array $options) use (
            &$requests,
        ): MockResponse {
            $requests[] = [$url, $options['headers'] ?? []];

            return new MockResponse('PNG');
        });
        $proxy = $this->proxy($client);

        static::assertSame('PNG', $proxy->get(14, 8681, 5698));
        static::assertSame('PNG', $proxy->get(14, 8681, 5698));
        static::assertCount(1, $requests);
        static::assertSame('https://tiles.example/14/8681/5698.png', $requests[0][0]);
        static::assertContains('User-Agent: Test/1.0', $requests[0][1]);
        static::assertFileExists($this->dir . '/14/8681/5698.png');
    }

    public function testServesStaleTileWhenUpstreamFails(): void
    {
        $file = $this->dir . '/14/1/2.png';
        new Filesystem()->dumpFile($file, 'OLD');
        touch($file, time() - (40 * 86_400));

        $proxy = $this->proxy(new MockHttpClient(new MockResponse('', ['http_code' => 503])));
        static::assertSame('OLD', $proxy->get(14, 1, 2));
        static::assertNull($proxy->get(14, 1, 3));
    }
}
