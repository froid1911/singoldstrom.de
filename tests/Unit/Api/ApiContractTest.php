<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\Contract\ApiContract;
use App\Api\Contract\ContractValidator;
use App\Api\Contract\OpenApiGenerator;
use App\Api\Contract\TypeScriptGenerator;
use JsonException;
use PHPUnit\Framework\TestCase;

final class ApiContractTest extends TestCase
{
    /**
     * @throws JsonException
     */
    public function testGeneratorsProduceTheSameContract(): void
    {
        $document = ApiContract::document();
        static::assertSame('3.0.3', $document['openapi']);

        $openApi = OpenApiGenerator::generate();
        $decoded = json_decode($openApi, true, 512, JSON_THROW_ON_ERROR);
        static::assertIsArray($decoded);
        static::assertSame('Singoldstrom API', $decoded['info']['title']);

        $types = TypeScriptGenerator::generate();
        static::assertStringContainsString('export interface Summary', $types);
        static::assertStringContainsString('export type ResolvedPlace = PlaceDetails | AreaDetails;', $types);
        static::assertStringContainsString('export interface QuickPicksResponse', $types);
    }

    public function testValidatorAcceptsValidAndRejectsInvalidPayloads(): void
    {
        $validator = ContractValidator::fromContract();
        static::assertSame([], $validator->validate(['error' => 'nicht gefunden'], 'ErrorResponse'));
        static::assertSame([], $validator->validate(['key' => 'de', 'name' => 'Deutschland'], 'QuickPick'));
        static::assertNotSame([], $validator->validate(['key' => 'de'], 'QuickPick'));
        static::assertNotSame(
            [],
            $validator->validate(['key' => 'de', 'name' => 'Deutschland', 'extra' => 1], 'QuickPick'),
        );
    }
}
