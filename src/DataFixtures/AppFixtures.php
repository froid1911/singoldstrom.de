<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\EvShare;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Import\ChargingImporter;
use App\Import\GermanyAggregateImporter;
use App\Import\MastrImporter;
use App\Import\NationalChargingNdjsonImporter;
use App\Place\PlaceDefinition;
use App\Place\PlaceResolver;
use App\Repository\PlaceRepository;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Override;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Dev data (make fixtures): MaStR and charging data from var/ if present (make mastr-extract, make mastr-aggregate,
 * make charging-extract, make charging-germany), otherwise the small test fixtures. Berlin (PLZ 10317) comes from the
 * synthetic fixtures only when the nationwide aggregate is missing. Generation estimates come from a synthetic
 * clear-sky model for yesterday, today and tomorrow, because Open-Meteo is mocked in development.
 */
final class AppFixtures extends Fixture
{
    private const string BERLIN_PLZ = '10317';

    public function __construct(
        private readonly MastrImporter $mastrImporter,
        private readonly ChargingImporter $chargingImporter,
        private readonly GermanyAggregateImporter $germanyMastr,
        private readonly NationalChargingNdjsonImporter $germanyCharging,
        private readonly PlaceResolver $places,
        private readonly PlaceRepository $placeRepository,
        private readonly FixtureEstimates $estimates,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        /** @var list<array{ags: string, name: string}> */
        #[Autowire('%app.ev_share.municipalities%')]
        private readonly array $evMunicipalities,
    ) {}

    #[Override]
    public function load(ObjectManager $manager): void
    {
        $default = $this->places->defaultPlace();
        $this->loadPlaces($manager);
        $this->loadMastr($default);
        $this->loadCharging($default);
        $this->estimates->load($manager);
        $this->loadEvShare($manager);
    }

    private function loadEvShare(ObjectManager $manager): void
    {
        $now = new DateTimeImmutable();
        $year = (int) $now->format('Y');
        $periods = [];
        for ($periodYear = $year - 1; $periodYear <= $year; ++$periodYear) {
            foreach ([1, 4, 7, 10] as $month) {
                $periods[] = sprintf('%04d-%02d-01', $periodYear, $month);
            }
        }
        $periods[] = sprintf('%04d-01-01', $year + 1);
        $count = 0;
        foreach ($this->evMunicipalities as $index => $municipality) {
            foreach ($periods as $periodIndex => $period) {
                $row = new EvShare($municipality['ags'], new DateTimeImmutable($period), $now);
                $row->update($municipality['name'], round(2.5 + ($index * 0.9) + ($periodIndex * 0.2), 1), $now);
                $manager->persist($row);
                ++$count;
            }
        }
        $run = new ImportRun(ImportType::EV_SHARE, $now);
        $run->succeed($count, $now, 'Synthetic KBA fixture');
        $manager->persist($run);
        $manager->flush();
    }

    private function loadPlaces(ObjectManager $manager): void
    {
        $file = 'tests/Fixtures/places/places.json';
        if (!is_file($this->projectDir . '/' . $file)) {
            return;
        }

        $entries = array_filter($this->jsonFile($file), is_array(...));
        foreach ($entries as $entry) {
            $definition = PlaceDefinition::fromArray($entry);
            if (null !== $this->placeRepository->findByPlz($definition->plz)) {
                continue;
            }
            $district = $entry['district'] ?? null;
            $state = $entry['state'] ?? null;
            $manager->persist(
                new Place(
                    $definition->plz,
                    $definition->name,
                    $definition->latitude,
                    $definition->longitude,
                    new DateTimeImmutable(),
                    is_string($district) ? $district : null,
                    is_string($state) ? $state : null,
                    $definition->municipalityKey,
                    $definition->postalCodes,
                ),
            );
        }
        $manager->flush();
    }

    private function loadMastr(Place $default): void
    {
        $this->mastrImporter->import(
            $this->json('var/mastr/mastr-schwabmuenchen.json', 'tests/Fixtures/mastr/mastr-schwabmuenchen.json'),
            $default,
            true,
        );
        if (is_file($this->projectDir . '/var/mastr/mastr-germany.ndjson')) {
            $this->germanyMastr->importFile($this->projectDir . '/var/mastr/mastr-germany.ndjson');

            return;
        }
        $berlin = $this->placeRepository->findByPlz(self::BERLIN_PLZ);
        if (null !== $berlin) {
            $this->mastrImporter->import(
                $this->json('var/mastr/mastr-10317.json', 'tests/Fixtures/mastr/mastr-berlin.json'),
                $berlin,
                true,
            );
        }
    }

    private function loadCharging(Place $default): void
    {
        $this->chargingImporter->import(
            $this->json(
                'var/charging/charging-schwabmuenchen.json',
                'tests/Fixtures/charging/charging-schwabmuenchen.json',
            ),
            $default,
        );
        if (is_file($this->projectDir . '/var/charging/charging-germany.ndjson')) {
            $this->germanyCharging->importFile($this->projectDir . '/var/charging/charging-germany.ndjson');

            return;
        }
        $berlin = $this->placeRepository->findByPlz(self::BERLIN_PLZ);
        if (null !== $berlin) {
            $this->chargingImporter->import(
                $this->json('var/charging/charging-10317.json', 'tests/Fixtures/charging/charging-berlin.json'),
                $berlin,
            );
        }
    }

    /**
     * Real data from make mastr-extract / make charging-extract if present, the test fixture otherwise.
     *
     * @return array<array-key, mixed>
     */
    private function json(string $real, string $fixture): array
    {
        $file = is_file($this->projectDir . '/' . $real)
            ? $this->projectDir . '/' . $real
            : $this->projectDir . '/' . $fixture;

        return $this->read($file);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function jsonFile(string $relative): array
    {
        return $this->read($this->projectDir . '/' . $relative);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function read(string $file): array
    {
        $payload = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($payload)) {
            throw new RuntimeException('Invalid fixture ' . $file);
        }

        return $payload;
    }
}
