<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Functional;

use Mossyleaf\SignIn\SignInBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /** @return iterable<FrameworkBundle|SecurityBundle|SignInBundle> */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SecurityBundle();
        yield new SignInBundle();
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_client' => true,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'translator' => true,
        ]);
        $container->extension('security', [
            'providers' => ['visitors' => ['memory' => null]],
            'firewalls' => ['main' => ['lazy' => true, 'logout' => ['path' => 'logout']]],
        ]);
        $services = $container->services();
        $services->set('logger', NullLogger::class);
        $services->set(AppServices::class)->autowire()->public();
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('routing.controllers');
        $routes->add('api_items', '/api/items')->controller([self::class, 'items']);
        $routes->add('signed_in', '/signed-in')->controller([self::class, 'signedIn']);
    }

    public static function items(): Response
    {
        return new Response('[]');
    }

    public static function signedIn(Request $request): Response
    {
        $request->getSession()->set('_accounts_id_token', 'id-1');

        return new Response();
    }
}
