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
use ZipArchive;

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

    public function testDownloadsAndUnpacksOnlyNeededFiles(): void
    {
        $zipFile = $this->dir . '/source.zip';
        $zip = new ZipArchive();
        $zip->open($zipFile, ZipArchive::CREATE);
        $zip->addFromString('EinheitenSolar_1.xml', '<EinheitenSolar/>');
        $zip->addFromString('EinheitenStromSpeicher_1.xml', '<EinheitenStromSpeicher/>');
        $zip->addFromString('AnlagenStromSpeicher_1.xml', '<AnlagenStromSpeicher/>');
        $zip->addFromString('Katalogwerte.xml', '<Katalogwerte/>');
        $zip->addFromString('EinheitenWind.xml', '<EinheitenWind/>');
        $zip->addFromString('Marktakteure_1.xml', '<Marktakteure/>');
        $zip->close();

        $downloader = new MastrDownloader(new MockHttpClient(new MockResponse((string) file_get_contents($zipFile))));
        $target = $this->dir . '/export.zip';
        $downloader->download('https://example.org/export.zip', $target);
        static::assertFileExists($target);

        $files = $downloader->unpack($target, $this->dir . '/xml');
        sort($files);

        static::assertSame(
            ['AnlagenStromSpeicher_1.xml', 'EinheitenSolar_1.xml', 'EinheitenStromSpeicher_1.xml', 'Katalogwerte.xml'],
            $files,
        );
        static::assertFileDoesNotExist($this->dir . '/xml/Marktakteure_1.xml');
    }

    public function testUnpackFailsForInvalidZip(): void
    {
        file_put_contents($this->dir . '/broken.zip', 'nope');
        $downloader = new MastrDownloader(new MockHttpClient());

        $this->expectException(RuntimeException::class);
        $downloader->unpack($this->dir . '/broken.zip', $this->dir . '/xml');
    }
}
