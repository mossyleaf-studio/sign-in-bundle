<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Mossyleaf\SignIn\Infrastructure\AccountsSession;
use PHPUnit\Framework\TestCase;

final class AccountsSessionTest extends TestCase
{
    public function testTheIdTokenIsRememberedInTheSession(): void
    {
        $requests = Sessions::requestStack();
        self::assertNull(new AccountsSession($requests)->idToken());

        new AccountsSession($requests)->remember('id-1');

        self::assertSame('id-1', new AccountsSession($requests)->idToken());
    }

    public function testASignInWithoutIdTokenForgetsThePreviousOne(): void
    {
        $session = new AccountsSession(Sessions::requestStack());
        $session->remember('id-1');

        $session->remember(null);

        self::assertNull($session->idToken());
    }

    public function testAnEmptyIdTokenCountsAsNone(): void
    {
        $session = new AccountsSession(Sessions::requestStack());

        $session->remember('');

        self::assertNull($session->idToken());
    }
}
