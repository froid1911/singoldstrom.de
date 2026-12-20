<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\Contract\OpenApiGenerator;
use App\Api\Contract\PhpDtoGenerator;
use App\Api\Contract\TypeScriptGenerator;
use JsonException;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Generates docs/openapi.json and frontend/src/api/generated.ts from the canonical API contract, or checks that
 * both generated files are up to date in CI.
 */
#[AsCommand(
    name: 'app:api:contract',
    description: 'Generates or checks the OpenAPI document and derived frontend API types',
)]
final class ApiContractCommand extends Command
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Fail if generated files differ from the contract');
    }

    /**
     * @throws JsonException
     */
    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $files = [
            $this->projectDir . '/docs/openapi.json' => OpenApiGenerator::generate(),
            $this->projectDir . '/frontend/src/api/generated.ts' => TypeScriptGenerator::generate(),
        ];
        foreach (PhpDtoGenerator::files() as $path => $content) {
            $files[$this->projectDir . '/' . $path] = $content;
        }
        $check = (bool) $input->getOption('check');
        $changed = [];
        foreach ($files as $path => $content) {
            $current = is_file($path) ? file_get_contents($path) : false;
            if ($current === $content) {
                continue;
            }
            if ($check) {
                $changed[] = $path;
                continue;
            }
            new Filesystem()->dumpFile($path, $content);
            $io->writeln('Wrote ' . $path);
        }
        if ($check && [] !== $changed) {
            $io->error('API contract files are out of date. Run: bin/console app:api:contract');
            foreach ($changed as $path) {
                $io->writeln(' - ' . $path);
            }

            return Command::FAILURE;
        }
        if ($check) {
            $io->success('API contract files are up to date.');
        }

        return Command::SUCCESS;
    }
}
