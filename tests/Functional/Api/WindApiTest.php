<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use App\Consumption\ConsumptionEstimator;
use App\Consumption\ConsumptionResolver;
use App\Entity\GenerationUnit;
use App\Entity\Place;
use App\Enum\EnergyCarrier;
use App\Enum\UnitStatus;
use App\Mastr\GenerationUnitRecord;
use App\Place\PlaceResolver;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WindApiTest extends ApiTestCase
{
    private static function addWindUnit(Place $place, float $kw, string $number = 'SEE900000000301'): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);
        $record = new GenerationUnitRecord(
            $number,
            EnergyCarrier::Wind,
            $kw,
            $kw,
            new DateTimeImmutable('2020-01-01'),
            null,
            UnitStatus::Operating,
            $place->plz,
            $place->name,
            48.18,
            10.76,
        );
        $em->persist(GenerationUnit::fromRecord($record, new DateTimeImmutable('2026-12-17 UTC'), $place));
        $em->flush();
    }

    public function testEstimatesWindFromMaStRCapacityAndForecast(): void
    {
        $this->world(withEstimates: false);
        self::mockWind();
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);
        $place = $resolver->defaultPlace();
        self::addWindUnit($place, 3000.0);

        $data = $this->get('/api/wind');

        static::assertResponseHeaderSame('Cache-Control', 'max-age=900, public');
        static::assertSame(3000.0, $data['capacityKw']);
        static::assertSame(1, $data['units']);
        static::assertIsFloat($data['nowKw']);
        static::assertGreaterThan(0.0, $data['nowKw']);
        static::assertSame('2026-12-17T12:00:00+01:00', $data['asOf']);
        static::assertIsArray($data['day']['points']);
        static::assertNotEmpty($data['day']['points']);
        static::assertSame('2026-12-17', $data['day']['date']);
        static::assertSame('Open-Meteo (DWD ICON)', $data['assumptions']['source']);
        static::assertSame(100, $data['assumptions']['dataHeightM']);
    }

    public function testReturnsAnEmptyEstimateWithoutWindUnits(): void
    {
        $this->world(withEstimates: false);
        // A failing forecast client must not be called when there are no wind units.
        self::mockWind(new MockHttpClient(new MockResponse('', ['http_code' => 503])));

        $data = $this->get('/api/wind');

        static::assertSame(0.0, $data['capacityKw']);
        static::assertSame(0, $data['units']);
        static::assertNull($data['nowKw']);
        static::assertSame([], $data['day']['points']);
        static::assertSame('Open-Meteo (DWD ICON)', $data['assumptions']['source']);
    }

    public function testUsesThePlacesOwnConsumptionForTheWindShare(): void
    {
        $this->world(withEstimates: false);
        self::mockWind();
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);
        $berlin = $resolver->findOrCreate('10317');
        static::assertInstanceOf(Place::class, $berlin);
        self::addWindUnit($berlin, 3000.0, 'SEE900000000302');

        $data = $this->get('/api/wind?plz=10317');

        $consumptionResolver = static::getContainer()->get(ConsumptionResolver::class);
        static::assertInstanceOf(ConsumptionResolver::class, $consumptionResolver);
        $consumption = $consumptionResolver->resolve($berlin);
        static::assertNotNull($consumption);
        $estimator = static::getContainer()->get(ConsumptionEstimator::class);
        static::assertInstanceOf(ConsumptionEstimator::class, $estimator);
        $nowKw = is_numeric($data['nowKw'] ?? null) ? (float) $data['nowKw'] : 0.0;
        $asOf = is_string($data['asOf'] ?? null) ? $data['asOf'] : '';
        $expected = round($nowKw / $estimator->kwFor($consumption, new DateTimeImmutable($asOf)), 4);
        static::assertSame($expected, $data['consumptionShare']);
    }

    public function testWithoutFreshForecastThePowerIsNull(): void
    {
        $this->world(withEstimates: false);
        $place = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $place);
        self::addWindUnit($place->defaultPlace(), 3000.0);
        self::mockWind(new MockHttpClient(new MockResponse('', ['http_code' => 503])));

        $data = $this->get('/api/wind');

        static::assertSame(3000.0, $data['capacityKw']);
        static::assertNull($data['nowKw']);
        static::assertNull($data['asOf']);
    }
}
