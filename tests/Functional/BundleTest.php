<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Functional;

use Mossyleaf\SignIn\Infrastructure\AccountsConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

final class BundleTest extends WebTestCase
{
    public function testTheRoutesNeedNoRoutingFile(): void
    {
        $router = self::getContainer()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        $check = $router->getRouteCollection()->get('login_check');
        $logout = $router->getRouteCollection()->get('logout');

        self::assertSame([['GET'], '/login/check'], [$check?->getMethods(), $check?->getPath()]);
        self::assertSame([['POST'], '/logout'], [$logout?->getMethods(), $logout?->getPath()]);
    }

    public function testAnAppReceivesTheServicesOfTheBundle(): void
    {
        $services = self::getContainer()->get(AppServices::class);
        self::assertInstanceOf(AppServices::class, $services);

        self::assertSame($services->oidc, $services->singleSignOn);
    }

    public function testTheConfigurationComesFromTheEnvironment(): void
    {
        self::assertEquals(
            new AccountsConfiguration('an-app', 'test', 'https://accounts.test/authorize', 'https://accounts.test/token', 'https://accounts.test/userinfo', 'https://accounts.test/end-session'),
            self::getContainer()->get(AccountsConfiguration::class),
        );
    }

    #[DataProvider('apiPaths')]
    public function testAWriteFromAnotherOriginIsRefused(string $path): void
    {
        $client = self::createClient();

        $client->request('POST', $path);
        self::assertResponseIsSuccessful();

        $client->request('POST', $path, server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    /** @return iterable<array{string}> */
    public static function apiPaths(): iterable
    {
        yield ['/api/items'];
        yield ['/%61pi/items'];
    }

    public function testSigningOutGoesThroughTheAccountsServer(): void
    {
        $client = self::createClient();

        $client->request('POST', '/logout');

        self::assertResponseRedirects('https://accounts.test/end-session?client_id=an-app');
    }

    public function testSigningOutReadsTheIdTokenBeforeTheSessionIsClosed(): void
    {
        $client = self::createClient();
        $client->request('GET', '/signed-in');

        $client->request('POST', '/logout');
        self::assertResponseRedirects('https://accounts.test/end-session?client_id=an-app&id_token_hint=id-1&post_logout_redirect_uri=http%3A%2F%2Flocalhost%2F');

        $client->request('POST', '/logout');
        self::assertResponseRedirects('https://accounts.test/end-session?client_id=an-app');
    }
}
