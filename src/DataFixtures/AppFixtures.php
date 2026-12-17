<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\GenerationEstimate;
use App\Entity\ImportRun;
use App\Enum\ImportType;
use App\Estimation\GenerationEstimator;
use App\Import\MastrImporter;
use App\Repository\OrientationBucketRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Override;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Dev data (make fixtures): MaStR data from var/mastr/mastr-schwabmuenchen.json if it exists
 * (make mastr-extract), otherwise the small test fixture; generation estimates from a synthetic
 * clear-sky model for yesterday, today and tomorrow, because Open-Meteo is mocked in development.
 */
final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly MastrImporter $mastrImporter,
        private readonly OrientationBucketRepository $buckets,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        #[Autowire('%app.city.latitude%')]
        private readonly float $latitude,
        #[Autowire('%app.city.longitude%')]
        private readonly float $longitude,
        #[Autowire('%app.estimation.performance_ratio%')]
        private readonly float $performanceRatio,
    ) {}

    #[Override]
    public function load(ObjectManager $manager): void
    {
        $this->loadMastr();
        $this->loadEstimates($manager);
    }

    private function loadMastr(): void
    {
        $real = $this->projectDir . '/var/mastr/mastr-schwabmuenchen.json';
        $file = is_file($real) ? $real : $this->projectDir . '/tests/Fixtures/mastr/mastr-schwabmuenchen.json';
        $payload = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($payload)) {
            throw new RuntimeException('Invalid MaStR fixture ' . $file);
        }
        $this->mastrImporter->import($payload, true);
    }

    private function loadEstimates(ObjectManager $manager): void
    {
        $start = new DateTimeImmutable('yesterday 00:00', new DateTimeZone('Europe/Berlin'));
        $from = $start->getTimestamp() - 3600;
        $to = $from + (3 * 86_400) + 7200;
        // Yesterday hazy, today clear, tomorrow mixed
        $clearness = static fn(int $ts): float => match (true) {
            $ts < ($from + 86_400 + 3600) => 0.45,
            $ts < ($from + (2 * 86_400) + 3600) => 0.95,
            default => 0.7,
        };

        $inputs = [];
        foreach ($this->buckets->findAll() as $bucket) {
            $series = [];
            for ($ts = $from; $ts < $to; $ts += 900) {
                $series[$ts] = ClearSkyIrradiance::gti(
                    $ts,
                    $this->latitude,
                    $this->longitude,
                    $bucket->azimuthDeg,
                    $bucket->tiltDeg,
                    $clearness($ts),
                );
            }
            $inputs[] = ['kwp' => $bucket->totalKwp, 'factor' => $bucket->factor, 'series' => $series];
        }

        $now = new DateTimeImmutable();
        foreach (GenerationEstimator::estimate($inputs, $this->performanceRatio) as $ts => $value) {
            $manager->persist(
                new GenerationEstimate(
                    new DateTimeImmutable('@' . $ts),
                    $value['kw'],
                    $value['irradiance'],
                    'fixture',
                    $now,
                ),
            );
        }

        $run = new ImportRun(ImportType::Irradiance, $now);
        $run->succeed(count($inputs), $now, 'Synthetic clear-sky fixture');
        $manager->persist($run);
        $manager->flush();
    }
}
