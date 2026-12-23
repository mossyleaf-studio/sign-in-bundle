<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Mossyleaf\SignIn\Infrastructure\SignInAttempts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class SignInAttemptsTest extends TestCase
{
    public function testAnAttemptGivesBackTheVerifierOfItsChallenge(): void
    {
        $attempts = new SignInAttempts(Sessions::requestStack());

        $attempt = $attempts->start();
        $verifier = $attempts->finish($attempt['state']);

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{22}$/', $attempt['state']);
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $verifier);
        self::assertSame(rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), $attempt['challenge']);
    }

    public function testAnAttemptIsUsedOnce(): void
    {
        $attempts = new SignInAttempts(Sessions::requestStack());
        $state = $attempts->start()['state'];
        $attempts->finish($state);

        self::assertRefused($attempts, $state);
    }

    #[DataProvider('unknownStates')]
    public function testAnUnknownStateIsRefusedAndLeavesTheOthers(string $unknown): void
    {
        $attempts = new SignInAttempts(Sessions::requestStack());
        $state = $attempts->start()['state'];

        self::assertRefused($attempts, $unknown);

        self::assertNotSame('', $attempts->finish($state));
    }

    /** @return iterable<string, array{string}> */
    public static function unknownStates(): iterable
    {
        yield 'forged' => ['forged'];
        yield 'empty' => [''];
    }

    public function testAnEmptyStateIsRefusedEvenWhenTheSessionHoldsOne(): void
    {
        $requests = Sessions::requestStack();
        $requests->getSession()->set('_accounts_sign_in', ['' => 'verifier']);

        self::assertRefused(new SignInAttempts($requests), '');
    }

    public function testTheSixthPendingSignInDropsTheOldest(): void
    {
        $attempts = new SignInAttempts(Sessions::requestStack());
        $states = array_map(static fn (): string => $attempts->start()['state'], range(1, 6));

        self::assertRefused($attempts, $states[0]);
        foreach (\array_slice($states, 1) as $state) {
            self::assertNotSame('', $attempts->finish($state));
        }
    }

    public function testAnUnreadableSessionCountsAsNoPendingSignIn(): void
    {
        $requests = Sessions::requestStack();
        $attempts = new SignInAttempts($requests);

        $requests->getSession()->set('_accounts_sign_in', 'broken');
        self::assertRefused($attempts, 'state');

        $requests->getSession()->set('_accounts_sign_in', ['state' => 1, 0 => 'verifier']);
        self::assertRefused($attempts, 'state');
    }

    private static function assertRefused(SignInAttempts $attempts, string $state): void
    {
        try {
            $attempts->finish($state);
            self::fail('The state was accepted.');
        } catch (CustomUserMessageAuthenticationException $exception) {
            self::assertSame('login.expired', $exception->getMessageKey());
        }
    }
}
