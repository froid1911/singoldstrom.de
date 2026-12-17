<?php

declare(strict_types=1);

namespace App\Tests\Unit\Mastr;

use App\Mastr\MastrDownloader;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class MastrDownloaderTest extends TestCase
{
    private string $dir;

    #[Override]
    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/mastr-dl-' . uniqid();
        mkdir($this->dir);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->dir);
    }

    public function testLocatesExportLinkOnDownloadPage(): void
    {
        $html = '<a href="https://download.marktstammdatenregister.de/Gesamtdatenexport_20261214_25.2.zip">Gesamtdatenexport</a>';
        $downloader = new MastrDownloader(new MockHttpClient(new MockResponse($html)));

        static::assertSame(
            'https://download.marktstammdatenregister.de/Gesamtdatenexport_20261214_25.2.zip',
            $downloader->locateExportUrl(),
        );
    }

    public function testRelativeLinksAreMadeAbsolute(): void
    {
        $downloader = new MastrDownloader(new MockHttpClient(
            new MockResponse('<a href="/files/Gesamtdatenexport_20261214.zip">x</a>'),
        ));

        static::assertSame(
            'https://www.marktstammdatenregister.de/files/Gesamtdatenexport_20261214.zip',
            $downloader->locateExportUrl(),
        );
    }

    public function testFailsWithoutLink(): void
    {
        $downloader = new MastrDownloader(new MockHttpClient(new MockResponse('<p>Wartungsarbeiten</p>')));

        $this->expectException(RuntimeException::class);
        $downloader->locateExportUrl();
    }

    public function testDownloadsToFile(): void
    {
        $downloader = new MastrDownloader(new MockHttpClient(new MockResponse('zip-bytes')));
        $target = $this->dir . '/export.zip';
        $downloader->download('https://example.org/export.zip', $target);

        static::assertSame('zip-bytes', file_get_contents($target));
        static::assertFileDoesNotExist($target . '.part');
    }
}
