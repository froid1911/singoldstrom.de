<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use App\Api\Contract\ContractValidator;
use JsonException;

final class ApiContractTest extends ApiTestCase
{
    /**
     * @throws JsonException
     */
    public function testPublicResponsesMatchContract(): void
    {
        $this->world();
        $validator = ContractValidator::fromContract();
        $endpoints = [
            '/api/summary' => 'Summary',
            '/api/generation' => 'Generation',
            '/api/buildout' => 'Buildout',
            '/api/segments' => 'Segments',
            '/api/balcony' => 'Balcony',
            '/api/charging-stations' => 'ChargingStations',
            '/api/meta' => 'Meta',
            '/api/best-times' => 'BestTimes',
            '/api/market' => 'Market',
            '/api/municipal' => 'Municipal',
            '/api/ev-share' => 'EvShare',
            '/api/mix' => 'CityMix',
            '/api/grid/prices' => 'GridPrices',
            '/api/grid/mix' => 'GridMix',
            '/api/grid/forecast' => 'GridForecast',
            '/api/solar-share' => 'SolarShare',
            '/api/comparison' => 'Comparison',
            '/api/hydro' => 'Hydro',
            '/api/wind' => 'Wind',
            '/api/now' => 'Now',
            '/api/heat-pump' => 'HeatPump',
            '/api/records' => 'Records',
            '/api/status' => 'StatusResponse',
            '/api/plants' => 'Plants',
            '/api/places' => 'PlacesResponse',
            '/api/places/quick-picks' => 'QuickPicksResponse',
            '/api/places/search?q=Berlin' => 'PlaceSearchResponse',
            '/api/places/nearby?latitude=48.1789&longitude=10.7578' => 'PlaceNearbyResponse',
            '/api/review' => 'ReviewYears',
            '/api/review/2025' => 'Review',
        ];
        foreach ($endpoints as $url => $schema) {
            $errors = $validator->validate($this->get($url), $schema, $url);
            static::assertSame([], $errors, $url . ' does not match ' . $schema);
        }
    }

    /**
     * @throws JsonException
     */
    public function testInternalEndpointsMatchContract(): void
    {
        $this->world();
        $validator = ContractValidator::fromContract();

        $this->client->request('GET', '/api/internal/places', server: [
            'HTTP_AUTHORIZATION' => 'Bearer test-import-token',
        ]);
        static::assertResponseIsSuccessful();
        $places = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        static::assertIsArray($places);
        static::assertSame([], $validator->validate($places, 'InternalPlacesResponse', '/api/internal/places'));

        $this->client->request('GET', '/api/internal/cron/consumption?token=wrong');
        static::assertResponseStatusCodeSame(401);
        $error = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        static::assertIsArray($error);
        static::assertSame([], $validator->validate($error, 'ErrorResponse', '/api/internal/cron/consumption'));
    }

    /**
     * @throws JsonException
     */
    public function testScenarioErrorMatchesErrorContract(): void
    {
        $this->world();
        $this->client->request('GET', '/api/scenario');
        static::assertResponseStatusCodeSame(503);
        $content = $this->client->getResponse()->getContent();
        static::assertIsString($content);
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        static::assertIsArray($data);
        $errors = ContractValidator::fromContract()->validate($data, 'ErrorResponse', '/api/scenario');
        static::assertSame([], $errors);
    }
}
