<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Functional;

use Mossyleaf\SignIn\Application\SingleSignOn;
use Mossyleaf\SignIn\Infrastructure\AccountsClient;
use Mossyleaf\SignIn\Infrastructure\AccountsSession;
use Mossyleaf\SignIn\Infrastructure\OidcSingleSignOn;
use Mossyleaf\SignIn\Infrastructure\SignInAttempts;
use Mossyleaf\SignIn\Presentation\ApiPreload;

final readonly class AppServices
{
    public function __construct(
        public SingleSignOn $singleSignOn,
        public OidcSingleSignOn $oidc,
        public AccountsClient $accounts,
        public AccountsSession $session,
        public SignInAttempts $attempts,
        public ApiPreload $preload,
    ) {
    }
}
