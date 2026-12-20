<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;
use Override;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Validates domain names at container compile time and delegates scalar/list/domain-specific checks to the focused
 * validators.
 */
final class AppConfigPass implements CompilerPassInterface
{
    /** @var list<string> */
    public const array DOMAINS = [
        'city',
        'comparison',
        'place',
        'holidays',
        'timezone',
        'mastr',
        'plants',
        'energy',
        'grid',
        'hydro',
        'ev_share',
        'estimation',
        'best_times',
        'market',
        'daily',
        'records',
        'municipal',
        'scenario',
        'review',
        'equivalents',
        'co2',
        'charging',
        'map',
        'monitoring',
        'status',
        'weather',
        'wind',
        'heat_pump',
        'consumption',
    ];

    #[Override]
    public function process(ContainerBuilder $container): void
    {
        /** @var array<string, mixed> $parameters */
        $parameters = $container->getParameterBag()->all();
        $this->validateDomains($parameters);
        ScalarConfigValidator::validate($parameters);
        ListConfigValidator::validate($parameters);
        SpecialConfigValidator::validate($parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function validateDomains(array $parameters): void
    {
        foreach (array_keys($parameters) as $key) {
            if (!str_starts_with($key, 'app.')) {
                continue;
            }
            $parts = explode('.', $key);
            if (!in_array($parts[1] ?? '', self::DOMAINS, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Unknown application config domain in parameter "%s".',
                    $key,
                ));
            }
        }
    }
}
