<?php

declare(strict_types=1);

namespace App\Tests\Functional\Place;

use App\Entity\Place;
use App\Place\PlaceResolver;
use App\Tests\Functional\Api\ApiTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Override;

/**
 * Type-ahead search over the bundled PLZ directory (and known places) plus nearest-place lookup for geolocation.
 */
final class PlaceSearchApiTest extends ApiTestCase
{
    private function searchWorld(): void
    {
        static::mockTime(self::NOW);
        $this->client = static::createClient();
        $this->client->disableReboot();
        self::defaultPlace();
    }

    #[Override]
    protected function world(bool $withEstimates = true): void
    {
        $this->searchWorld();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function search(string $query): array
    {
        $this->client->request('GET', '/api/places/search?q=' . rawurlencode($query));
        static::assertResponseIsSuccessful();
        /** @var array{results: list<array<string, mixed>>} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $data['results'];
    }

    public function testShortQueriesReturnNoResults(): void
    {
        $this->searchWorld();

        static::assertSame([], $this->search(''));
        static::assertSame([], $this->search('1'));
        static::assertSame([], $this->search('B'));
    }

    public function testSearchFindsPostalCodePrefixesAndPlaceNames(): void
    {
        $this->searchWorld();

        $prefix = $this->search('1031');
        static::assertSame(['10313', '10315', '10317', '10318', '10319'], array_column($prefix, 'plz'));
        /** @var array<string, mixed> $entry */
        $entry = $prefix[2];
        static::assertSame('Berlin', $entry['name']);
        static::assertSame('Berlin', $entry['state']);
        static::assertFalse($entry['known']);

        $schwab = $this->search('schwabmuenchen');
        static::assertSame('86830', $schwab[0]['plz']);
        static::assertSame('Schwabmünchen', $schwab[0]['name']);
        static::assertTrue($schwab[0]['known']);

        $munich = $this->search('muenchen');
        static::assertSame('area', $munich[0]['kind']);
        static::assertSame('stadt-muenchen', $munich[0]['key']);
        static::assertSame('München', $munich[0]['displayName']);
        $munichPlz = array_values(array_filter(
            $munich,
            static fn(array $result): bool => 'plz' === ($result['kind'] ?? null),
        ));
        static::assertNotEmpty($munichPlz);
        static::assertSame('80331', $munichPlz[0]['plz']);
        static::assertSame('München', $munichPlz[0]['name']);

        $combined = $this->search('10317 berlin');
        static::assertSame('10317', $combined[0]['plz']);
        static::assertSame([], $this->search('10317 münchen'));

        $alias = $this->search('Lindenau');
        static::assertSame('01945', $alias[0]['plz']);
    }

    public function testSearchFindsAliasAndReturnsSharedPlzAliases(): void
    {
        $this->searchWorld();

        $alias = $this->search('Mainstockheim');
        static::assertNotEmpty($alias);
        static::assertSame('97320', $alias[0]['plz']);
        static::assertSame('Buchbrunn', $alias[0]['name']);
        static::assertSame('Mainstockheim', $alias[0]['displayName']);

        $byPlz = $this->search('97320');
        static::assertSame('Buchbrunn', $byPlz[0]['displayName']);

        $this->client->request('GET', '/api/places/97320');
        static::assertResponseIsSuccessful();
        /** @var array{name: string, aliases: list<string>} $place */
        $place = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('Buchbrunn', $place['name']);
        static::assertContains('Mainstockheim', $place['aliases']);
        static::assertContains('Albertshofen', $place['aliases']);
        static::assertNotContains('Buchbrunn', $place['aliases']);
    }

    public function testSearchRespectsTheLimit(): void
    {
        $this->searchWorld();

        $results = $this->search('Berlin');
        static::assertLessThanOrEqual(20, count($results));
        static::assertSame('area', $results[0]['kind']);
        static::assertSame('stadt-berlin', $results[0]['key']);
        static::assertSame('city', $results[0]['level']);
        static::assertContains('bezirk-berlin-lichtenberg', array_column($results, 'key'));
    }

    public function testSearchFindsKnownPlacesWithTheirOwnLabels(): void
    {
        $this->searchWorld();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        static::assertInstanceOf(EntityManagerInterface::class, $em);
        $em->persist(
            new Place(
                '10317',
                'Berlin',
                52.4979,
                13.4908,
                new \DateTimeImmutable(self::NOW),
                district: 'Lichtenberg',
                state: 'Berlin',
            ),
        );
        $em->flush();

        $results = $this->search('lichtenberg');
        // The Berlin borough comes first; the PLZ places (including the known place with its own label) follow
        static::assertSame('area', $results[0]['kind']);
        static::assertSame('bezirk-berlin-lichtenberg', $results[0]['key']);
        static::assertContains('95192', array_column($results, 'plz'));
        $berlin = null;
        foreach ($results as $result) {
            if ('10317' !== $result['plz']) {
                continue;
            }
            $berlin = $result;
            break;
        }
        static::assertIsArray($berlin);
        static::assertSame('Berlin-Lichtenberg', $berlin['displayName']);
        static::assertTrue($berlin['known']);

        $byPlace = $this->search('10317');
        static::assertSame('10317', $byPlace[0]['plz']);
        static::assertTrue($byPlace[0]['known']);
    }

    public function testNearbyReturnsTheClosestPostalCode(): void
    {
        $this->searchWorld();

        $this->client->request('GET', '/api/places/nearby?latitude=52.4979&longitude=13.4908');
        static::assertResponseIsSuccessful();
        /** @var array{place: array<string, mixed>} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('10317', $data['place']['plz']);
        static::assertSame('Berlin', $data['place']['name']);
        static::assertFalse($data['place']['isDefault']);

        $this->client->request('GET', '/api/places/nearby?latitude=48.179&longitude=10.757');
        static::assertResponseIsSuccessful();
        /** @var array{place: array<string, mixed>} $default */
        $default = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('86830', $default['place']['plz']);
        static::assertTrue($default['place']['isDefault']);
    }

    public function testNearbyRejectsInvalidCoordinatesAndUnknownAreas(): void
    {
        $this->searchWorld();

        foreach ([
            '',
            '?latitude=abc&longitude=1',
            '?latitude=100&longitude=1',
            '?latitude=52&longitude=200',
        ] as $query) {
            $this->client->request('GET', '/api/places/nearby' . $query);
            static::assertResponseStatusCodeSame(400, $query);
        }
        $this->client->request('GET', '/api/places/nearby?latitude=48.8566&longitude=2.3522');
        static::assertResponseStatusCodeSame(404);
        /** @var array{error: string} $error */
        $error = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertStringContainsString('Kein Ort', $error['error']);
    }

    public function testPlaceLookupStillWorksAfterStaticSearchRoutes(): void
    {
        $this->searchWorld();
        $resolver = static::getContainer()->get(PlaceResolver::class);
        static::assertInstanceOf(PlaceResolver::class, $resolver);

        $this->client->request('GET', '/api/places/10317');
        static::assertResponseIsSuccessful();
        /** @var array{plz: string, name: string} $place */
        $place = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        static::assertSame('10317', $place['plz']);
        static::assertSame('Berlin', $place['name']);
    }
}
