<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Tests\Functional\EstimationTestCase;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class SourceSyncTest extends EstimationTestCase
{
    private KernelBrowser $client;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        static::mockTime(self::NOW);
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testGenericSyncEndpointRunsRegisteredSource(): void
    {
        $this->client->request('POST', '/api/internal/source/referenceYear/sync', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);

        static::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        static::assertIsArray($data);
        static::assertSame('success', $data['status']);
        static::assertSame('reference year not due', $data['message']);
    }

    public function testUnknownSourceReturnsAUniformFailure(): void
    {
        $this->client->request('POST', '/api/internal/source/unknown-src/sync', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);

        static::assertResponseStatusCodeSame(422);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        static::assertIsArray($data);
        static::assertSame('failed', $data['status']);
        static::assertSame('Unknown source "unknown-src".', $data['message']);
    }

    public function testInvalidSourceKeyIsRejected(): void
    {
        $this->client->request('POST', '/api/internal/source/bad!/sync', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);

        static::assertResponseStatusCodeSame(400);
    }

    public function testInvalidPostalCodeIsRejected(): void
    {
        $this->client->request('POST', '/api/internal/source/referenceYear/sync?plz=1234', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);

        static::assertResponseStatusCodeSame(400);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        static::assertSame('failed', $data['status']);
        static::assertStringContainsString('5-digit', (string) $data['message']);
    }

    public function testUnknownPostalCodeReturnsNotFoundInsteadOfUsingDefaultPlace(): void
    {
        $this->client->request('POST', '/api/internal/source/referenceYear/sync?plz=99999', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);

        static::assertResponseStatusCodeSame(404);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        static::assertSame('failed', $data['status']);
        static::assertStringContainsString('99999', (string) $data['message']);
    }
}
