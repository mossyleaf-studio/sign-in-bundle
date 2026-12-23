<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Mossyleaf\SignIn\Infrastructure\AccountsConfiguration;
use Mossyleaf\SignIn\Infrastructure\AccountsSession;
use Mossyleaf\SignIn\Infrastructure\OidcSingleSignOn;
use Mossyleaf\SignIn\Infrastructure\SignInAttempts;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class OidcSingleSignOnTest extends TestCase
{
    private RequestStack $requests;

    protected function setUp(): void
    {
        $this->requests = Sessions::requestStack();
    }

    public function testSigningInAsksForACodeTiedToAPendingAttempt(): void
    {
        $url = $this->singleSignOn()->signInUrl();

        self::assertStringStartsWith('https://accounts.test/authorize?', $url);
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);
        $state = $query['state'] ?? null;
        self::assertIsString($state);
        $verifier = new SignInAttempts($this->requests)->finish($state);
        self::assertSame([
            'response_type' => 'code',
            'client_id' => 'an-app',
            'redirect_uri' => 'https://an-app.test/login/check',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], $query);
    }

    public function testAnAddressWithAQueryKeepsIt(): void
    {
        self::assertStringStartsWith('https://accounts.test/authorize?tenant=moss&response_type=code&', $this->singleSignOn(authorizeUrl: 'https://accounts.test/authorize?tenant=moss')->signInUrl());
    }

    public function testSigningOutComesBackToTheAppWhenTheIdTokenIsKnown(): void
    {
        new AccountsSession($this->requests)->remember('id-1');

        self::assertSame(
            'https://accounts.test/end-session?client_id=an-app&id_token_hint=id-1&post_logout_redirect_uri=https%3A%2F%2Fan-app.test%2F',
            $this->singleSignOn()->signOutUrl(),
        );
    }

    public function testSigningOutWithoutIdTokenAsksForNoReturnAddress(): void
    {
        self::assertSame('https://accounts.test/end-session?client_id=an-app', $this->singleSignOn()->signOutUrl());
    }

    private function singleSignOn(string $authorizeUrl = 'https://accounts.test/authorize'): OidcSingleSignOn
    {
        $routes = new RouteCollection();
        $routes->add('login_check', new Route('/login/check'));

        return new OidcSingleSignOn(
            new AccountsConfiguration('an-app', 'secret', $authorizeUrl, 'https://accounts.test/token', 'https://accounts.test/userinfo', 'https://accounts.test/end-session'),
            new SignInAttempts($this->requests),
            new AccountsSession($this->requests),
            new UrlGenerator($routes, new RequestContext(host: 'an-app.test', scheme: 'https')),
            new UrlHelper($this->requests),
        );
    }
}
