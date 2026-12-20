<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Consumption\BerlinWfsClient;
use App\Consumption\FrankfurtConsumptionClient;
use App\Consumption\KometClient;
use App\Consumption\RlpConsumptionClient;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Shared fixtures for the lazy consumption sources: keeps tests offline and resets the file cache between cases.
 */
final class ConsumptionFixture
{
    public static function mockBerlin(Container $container): void
    {
        self::clearCache($container);
        $test = self::testContainer($container);
        $payloads = [];
        foreach ([
            'berlin-bezirke-totals.json',
            'berlin-bezirke-details.json',
            'berlin-plz-totals.json',
            'berlin-plz-details.json',
        ] as $file) {
            $payloads[] = new JsonMockResponse(self::json($file));
        }
        $test->set(
            BerlinWfsClient::class,
            new BerlinWfsClient(new MockHttpClient($payloads), 'https://example.test/berlin-wfs'),
        );
    }

    public static function mockKomet(Container $container): void
    {
        self::clearCache($container);
        $test = self::testContainer($container);
        $test->set(KometClient::class, new KometClient(new MockHttpClient([new JsonMockResponse(self::json(
            'komet.json',
        ))]), 'https://example.test/komet'));
    }

    public static function mockRlp(Container $container): void
    {
        self::clearCache($container);
        $test = self::testContainer($container);
        $csv = (string) file_get_contents(__DIR__ . '/../Fixtures/consumption/rlp-mainz.csv');
        $test->set(RlpConsumptionClient::class, new RlpConsumptionClient(new MockHttpClient([new MockResponse(
            $csv,
        )]), 'https://example.test/rlp/{code}'));
    }

    public static function mockFrankfurt(Container $container): void
    {
        self::clearCache($container);
        $test = self::testContainer($container);
        $csv = (string) file_get_contents(__DIR__ . '/../Fixtures/consumption/frankfurt.csv');
        $test->set(FrankfurtConsumptionClient::class, new FrankfurtConsumptionClient(
            new MockHttpClient([new MockResponse($csv)]),
            'https://example.test/frankfurt',
        ));
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function json(string $file): array
    {
        $payload = json_decode(
            (string) file_get_contents(__DIR__ . '/../Fixtures/consumption/' . $file),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        if (!is_array($payload)) {
            throw new \RuntimeException('Invalid fixture ' . $file);
        }

        return $payload;
    }

    public static function clearCache(Container $container): void
    {
        $directory = $container->getParameter('app.consumption.cache_directory');
        if (!is_string($directory)) {
            return;
        }
        foreach (glob(rtrim($directory, '/') . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private static function testContainer(Container $container): TestContainer
    {
        if (!$container instanceof TestContainer) {
            throw new \RuntimeException('Expected the Symfony test container.');
        }

        return $container;
    }
}
