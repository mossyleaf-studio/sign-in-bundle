<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Infrastructure;

use Mossyleaf\SignIn\Application\SingleSignOn;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class OidcSingleSignOn implements SingleSignOn
{
    public function __construct(
        private AccountsConfiguration $configuration,
        private SignInAttempts $attempts,
        private AccountsSession $session,
        private UrlGeneratorInterface $urls,
        private UrlHelper $address,
    ) {
    }

    public function signInUrl(): string
    {
        $attempt = $this->attempts->start();

        return self::withQuery($this->configuration->authorizeUrl, [
            'response_type' => 'code',
            'client_id' => $this->configuration->clientId,
            'redirect_uri' => $this->redirectUri(),
            'scope' => 'openid email profile',
            'state' => $attempt['state'],
            'code_challenge' => $attempt['challenge'],
            'code_challenge_method' => 'S256',
        ]);
    }

    public function signOutUrl(): string
    {
        $idToken = $this->session->idToken();
        if (null === $idToken) {
            return self::withQuery($this->configuration->logoutUrl, ['client_id' => $this->configuration->clientId]);
        }

        return self::withQuery($this->configuration->logoutUrl, [
            'client_id' => $this->configuration->clientId,
            'id_token_hint' => $idToken,
            'post_logout_redirect_uri' => $this->address->getAbsoluteUrl('/'),
        ]);
    }

    public function redirectUri(): string
    {
        return $this->urls->generate('login_check', [], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    /** @param array<string, string> $query */
    private static function withQuery(string $url, array $query): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query, '', '&', \PHP_QUERY_RFC3986);
    }
}
