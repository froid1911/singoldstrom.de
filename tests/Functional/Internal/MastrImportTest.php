<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Entity\ImportRun;
use App\Entity\PvUnit;
use App\Entity\StorageUnit;
use App\Enum\ImportStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MastrImportTest extends WebTestCase
{
    private const string FIXTURE = __DIR__ . '/../../Fixtures/mastr/mastr-schwabmuenchen.json';

    /**
     * @return array<string, mixed>
     */
    private static function payload(): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) file_get_contents(self::FIXTURE), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<array-key, mixed>|string $payload
     */
    private static function post(KernelBrowser $client, array|string $payload, string $query = ''): void
    {
        $client->request(
            'POST',
            '/api/internal/import/mastr' . $query,
            server: ['HTTP_AUTHORIZATION' => 'Bearer test-import-token', 'CONTENT_TYPE' => 'application/json'],
            content: is_string($payload) ? $payload : json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    private static function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    public function testImportCreatesUnitsAndImportRun(): void
    {
        $client = static::createClient();
        self::post($client, self::payload());

        static::assertResponseIsSuccessful();
        static::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        static::assertSame('success', $data['status']);
        static::assertSame(10, $data['rowCount']);

        $em = self::em();
        static::assertSame(7, $em->getRepository(PvUnit::class)->count());
        static::assertSame(3, $em->getRepository(StorageUnit::class)->count());
        $run = $em->getRepository(ImportRun::class)->findOneBy([]);
        static::assertInstanceOf(ImportRun::class, $run);
        static::assertSame(ImportStatus::Success, $run->status);
    }

    public function testReimportUpdatesAndRemovesUnits(): void
    {
        $client = static::createClient();
        self::post($client, self::payload());

        $payload = self::payload();
        static::assertIsArray($payload['pvUnits']);
        array_pop($payload['pvUnits']);
        $payload['pvUnits'][0]['grossKwp'] = 10.5;
        self::post($client, $payload);
        static::assertResponseIsSuccessful();

        $em = self::em();
        $em->clear();
        static::assertSame(6, $em->getRepository(PvUnit::class)->count());
        $unit = $em->getRepository(PvUnit::class)->findOneBy(['mastrNumber' => 'SEE900000000001']);
        static::assertInstanceOf(PvUnit::class, $unit);
        static::assertSame(10.5, $unit->grossKwp);
    }

    public function testPlausibilityCheckRejectsLargeDeviation(): void
    {
        $client = static::createClient();
        self::post($client, self::payload());

        // Remove the 749.5 kWp ground-mounted unit → capacity drops by > 90 %
        $payload = self::payload();
        static::assertIsArray($payload['pvUnits']);
        $payload['pvUnits'] = array_values(array_filter(
            $payload['pvUnits'],
            static fn(array $unit): bool => 'SEE900000000003' !== $unit['mastrNumber'],
        ));
        self::post($client, $payload);

        static::assertResponseStatusCodeSame(422);
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        static::assertSame('failed', $data['status']);
        static::assertStringContainsString('Plausibility check failed', $data['message']);
        static::assertSame(7, self::em()->getRepository(PvUnit::class)->count());

        self::post($client, $payload, '?force=1');
        static::assertResponseIsSuccessful();
    }

    public function testRejectsInvalidPayloads(): void
    {
        $client = static::createClient();

        self::post($client, 'kein json');
        static::assertResponseStatusCodeSame(400);

        self::post($client, ['pvUnits' => []]);
        static::assertResponseStatusCodeSame(422);

        self::post($client, ['pvUnits' => [['grossKwp' => 5]]]);
        static::assertResponseStatusCodeSame(422);
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        static::assertStringContainsString('mastrNumber', $data['message']);
    }

    public function testRequiresToken(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/internal/import/mastr', content: '{}');

        static::assertResponseStatusCodeSame(401);
    }
}
