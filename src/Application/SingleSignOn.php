<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Application;

interface SingleSignOn
{
    public function signInUrl(): string;

    public function signOutUrl(): string;
}
