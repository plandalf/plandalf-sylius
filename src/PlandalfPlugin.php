<?php

declare(strict_types=1);

namespace Plandalf\SyliusPlugin;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class PlandalfPlugin extends AbstractBundle
{
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/hooks.yaml');
        $builder->prependExtensionConfig('doctrine_migrations', ['migrations_paths' => [
            'PlandalfMigrations' => dirname(__DIR__) . '/migrations',
        ]]);
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.yaml');
    }
}
