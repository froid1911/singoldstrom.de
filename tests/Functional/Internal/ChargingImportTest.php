<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Entity\ChargingStation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ChargingImportTest extends WebTestCase
{
    private static function post(KernelBrowser $client, string $content): void
    {
        $client->request(
            'POST',
            '/api/internal/source/charging/sync',
            server: ['HTTP_AUTHORIZATION' => 'Bearer test-import-token', 'CONTENT_TYPE' => 'application/json'],
            content: $content,
        );
    }

    public function testImportAndReimport(): void
    {
        $client = static::createClient();
        $json = (string) file_get_contents(__DIR__ . '/../../Fixtures/charging/charging-schwabmuenchen.json');
        self::post($client, $json);
        static::assertResponseIsSuccessful();

        $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        array_pop($payload['stations']);
        self::post($client, json_encode($payload, JSON_THROW_ON_ERROR));
        static::assertResponseIsSuccessful();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);
        static::assertSame(3, $em->getRepository(ChargingStation::class)->count());
    }

    public function testRejectsInvalidPayloads(): void
    {
        $client = static::createClient();
        self::post($client, 'nope');
        static::assertResponseStatusCodeSame(400);
        self::post($client, '{"stations": [{"externalId": "x"}]}');
        static::assertResponseStatusCodeSame(422);
        self::post($client, '{"stations": []}');
        static::assertResponseStatusCodeSame(422);
    }
}
