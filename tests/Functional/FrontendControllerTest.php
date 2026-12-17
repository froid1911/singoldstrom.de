<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class FrontendControllerTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pages(): iterable
    {
        yield 'home' => ['/', 'Singoldstrom – Sonnenstrom in Schwabmünchen'];
        yield 'about' => ['/ueber', 'Über & Methodik – Singoldstrom'];
        yield 'imprint' => ['/impressum', 'Impressum – Singoldstrom'];
        yield 'privacy' => ['/datenschutz', 'Datenschutz – Singoldstrom'];
    }

    #[DataProvider('pages')]
    public function testRendersShell(string $path, string $title): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $path);

        self::assertResponseIsSuccessful();
        static::assertSame($title, $crawler->filter('title')->text());
        static::assertSame('de', $crawler->filter('html')->attr('lang'));
        static::assertCount(1, $crawler->filter('#app'));
        // Inline script sets the theme before first paint
        static::assertStringContainsString('singoldstrom-theme', (string) $client->getResponse()->getContent());
        static::assertStringContainsString('public', (string) $client->getResponse()->headers->get('Cache-Control'));
    }

    public function testDoesNotLoadExternalResources(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $content = (string) $client->getResponse()->getContent();
        static::assertStringNotContainsString('fonts.googleapis', $content);
        static::assertStringNotContainsString('https://cdn', $content);
    }
}
