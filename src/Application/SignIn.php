<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Application;

final readonly class SignIn
{
    /** @param list<string> $groups */
    public function __construct(
        public string $accountId,
        public ?string $email,
        public ?string $name = null,
        public ?string $workspace = null,
        public bool $emailVerified = false,
        public ?string $username = null,
        public ?string $timezone = null,
        public array $groups = [],
    ) {
    }
}
