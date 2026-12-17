<?php

declare(strict_types=1);

namespace App;

use Override;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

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
