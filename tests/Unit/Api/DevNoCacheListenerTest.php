<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Controller\Api\DevNoCacheListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class DevNoCacheListenerTest extends TestCase
{
    private function cacheControl(string $environment, string $path): string
    {
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge(3600);
        $event = new ResponseEvent(
            $this->createStub(HttpKernelInterface::class),
            Request::create($path),
            HttpKernelInterface::MAIN_REQUEST,
            $response,
        );
        new DevNoCacheListener($environment)->onResponse($event);

        return (string) $response->headers->get('Cache-Control');
    }

    public function testDisablesApiCachingInDev(): void
    {
        static::assertSame('no-store, private', $this->cacheControl('dev', '/api/charging-stations'));
    }

    public function testKeepsHeadersInProductionAndOutsideTheApi(): void
    {
        static::assertSame('max-age=3600, public', $this->cacheControl('prod', '/api/charging-stations'));
        static::assertSame('max-age=3600, public', $this->cacheControl('dev', '/ueber'));
    }
}
