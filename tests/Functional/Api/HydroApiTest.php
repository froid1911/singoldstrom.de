<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

/**
 * Test world: two operating hydropower units, SEE900000000201 (150 kW) and SEE900000000202 (11 kW).
 */
final class HydroApiTest extends ApiTestCase
{
    public function testCapacityAndAnnualYield(): void
    {
        $this->world(withEstimates: false);

        $data = $this->get('/api/hydro');

        static::assertResponseHeaderSame('Cache-Control', 'max-age=3600, public');
        static::assertSame(2, $data['units']);
        static::assertSame(161.0, $data['capacityKw']);
        // 161 kW × 4,132 h = 665.3 MWh
        static::assertSame(665.0, $data['annualMwh']);
        // of 76,500 MWh annual consumption
        static::assertSame(0.0087, $data['consumptionShare']);
        // 665.252 MWh × 400 g/kWh (test config)
        static::assertSame(266.0, $data['co2Tonnes']);
        static::assertSame(
            [
                'fullLoadHours' => 4132,
                'source' => 'Energienutzungsplan (bifa, 27.03.2025), Tabelle 29: 21.361 MWh/a bei 5.170 kW',
            ],
            $data['assumptions'],
        );
    }

    public function testConsumptionShareUsesThePlacesOwnConsumption(): void
    {
        $this->world(withEstimates: false);
        $resolver = static::getContainer()->get(\App\Place\PlaceResolver::class);
        static::assertInstanceOf(\App\Place\PlaceResolver::class, $resolver);
        $berlin = $resolver->findOrCreate('10317');
        static::assertInstanceOf(\App\Entity\Place::class, $berlin);
        $em = static::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);
        static::assertInstanceOf(\Doctrine\ORM\EntityManagerInterface::class, $em);
        $em->persist(\App\Entity\HydroUnit::fromRecord(
            new \App\Mastr\HydroUnitRecord(
                'SEE900000000299',
                1000.0,
                1000.0,
                new \DateTimeImmutable('2000-01-01'),
                null,
                \App\Enum\UnitStatus::Operating,
                '10317',
                'Berlin',
                52.5,
                13.49,
            ),
            new \DateTimeImmutable('2026-12-17 UTC'),
            $berlin,
        ));
        $em->flush();

        $data = $this->get('/api/hydro?plz=10317');

        $consumptionResolver = static::getContainer()->get(\App\Consumption\ConsumptionResolver::class);
        static::assertInstanceOf(\App\Consumption\ConsumptionResolver::class, $consumptionResolver);
        $consumption = $consumptionResolver->resolve($berlin);
        static::assertNotNull($consumption);
        static::assertIsFloat($data['annualMwh']);
        static::assertEqualsWithDelta(
            $data['annualMwh'] / $consumption->annualMwh(),
            $data['consumptionShare'],
            0.0001,
        );
    }

    public function testNoCurrentOutputAndNoDischarge(): void
    {
        $this->world(withEstimates: false);

        $data = $this->get('/api/hydro');

        foreach (['nowKw', 'asOf', 'gauges', 'day', 'calibrated', 'shareOfCapacity'] as $key) {
            static::assertArrayNotHasKey($key, $data);
        }
    }

    public function testOnlyTheSumIsPublished(): void
    {
        $this->world(withEstimates: false);

        $body = json_encode($this->get('/api/hydro'), JSON_THROW_ON_ERROR);

        static::assertStringNotContainsString('SEE9', $body);
        static::assertStringNotContainsString('operator', $body);
    }
}
