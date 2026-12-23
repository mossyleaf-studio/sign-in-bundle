<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class SignInBundle extends AbstractBundle
{
    /** @param array<mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->services()
            ->defaults()->autowire()->autoconfigure()
            ->load('Mossyleaf\\SignIn\\', __DIR__)
            ->exclude([__FILE__, __DIR__.'/Application/SignIn.php', __DIR__.'/Infrastructure/AccountsSignIn.php']);
    }
}
