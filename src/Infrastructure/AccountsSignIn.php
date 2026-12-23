<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Infrastructure;

use Mossyleaf\SignIn\Application\SignIn;

final readonly class AccountsSignIn
{
    public function __construct(
        public SignIn $command,
        public ?string $idToken,
    ) {
    }
}
