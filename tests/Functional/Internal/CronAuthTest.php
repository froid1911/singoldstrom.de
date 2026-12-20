<?php

declare(strict_types=1);

namespace App\Tests\Functional\Internal;

use App\Tests\Functional\EstimationTestCase;

final class CronAuthTest extends EstimationTestCase
{
    public function testCronRequiresToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/internal/cron/irradiance?token=wrong');
        static::assertResponseStatusCodeSame(401);

        // The import token does not open cron endpoints
        $client->request('GET', '/api/internal/cron/irradiance?token=test-import-token');
        static::assertResponseStatusCodeSame(401);
    }
}
