<?php

declare(strict_types=1);

namespace App\Tests\Unit\Consumption;

use App\Consumption\ConsumptionCache;
use App\Consumption\ConsumptionCacheIndex;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;

final class ConsumptionCacheTest extends TestCase
{
    private string $directory;

    #[Override]
    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/singoldstrom-consumption-' . bin2hex(random_bytes(4));
    }

    #[Override]
    protected function tearDown(): void
    {
        $files = glob($this->directory . '/*');
        foreach (false === $files ? [] : $files as $file) {
            if (!is_file($file)) {
                continue;
            }

            unlink($file);
        }
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testWritesReadsAndExpiresCachedData(): void
    {
        $clock = new MockClock('2026-12-20 10:00:00 UTC');
        $cache = new ConsumptionCache($this->directory, $clock, new NullLogger());

        $cache->write('test-key', ['rows' => [1, 2]]);
        $fresh = $cache->readFresh('test-key', 3600);
        static::assertSame([1, 2], $fresh['rows'] ?? null);
        static::assertSame('2026-12-20T10:00:00+00:00', $fresh['fetchedAt'] ?? null);

        $clock->sleep(4000);
        static::assertNull($cache->readFresh('test-key', 3600));
        static::assertNotNull($cache->readStale('test-key'));
        static::assertSame(
            '2026-12-20T10:00:00+00:00',
            new ConsumptionCacheIndex($this->directory)->latestFetchedAt('test-'),
        );
    }

    public function testLockAndReleaseAndCorruptFile(): void
    {
        $cache = new ConsumptionCache($this->directory, new MockClock('2026-12-20 10:00:00 UTC'), new NullLogger());
        $handle = $cache->lock('test-key');
        static::assertNotNull($handle);
        $cache->release($handle);
        $cache->release(null);

        file_put_contents($this->directory . '/broken.json', '{broken');
        static::assertNull($cache->readFresh('broken', 3600));
    }
}
