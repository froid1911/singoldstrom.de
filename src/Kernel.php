<?php

declare(strict_types=1);

namespace App;

use App\DependencyInjection\AppConfigPass;
use Override;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param ContainerBuilder $container
     */
    #[Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new AppConfigPass());
    }

    /**
     * All timestamps are stored and computed in UTC; local days (Europe/Berlin) only in the API layer.
     */
    #[Override]
    public function boot(): void
    {
        date_default_timezone_set('UTC');
        parent::boot();
    }

    /**
     * The deploy workflow writes APP_BUILD_ID, so every FTP deploy gets a fresh container cache.
     * Without SSH there is no other way to clear var/cache/prod.
     */
    #[Override]
    public function getCacheDir(): string
    {
        $buildId = preg_replace('/[^a-zA-Z0-9]/', '', $_SERVER['APP_BUILD_ID'] ?? '');
        if (null === $buildId || '' === $buildId || 'prod' !== $this->environment) {
            return parent::getCacheDir();
        }

        return $this->getProjectDir() . '/var/cache/' . $this->environment . '-' . $buildId;
    }

    /**
     * @return list<string> An array of allowed values for APP_ENV
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
