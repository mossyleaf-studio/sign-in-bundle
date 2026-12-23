<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Mossyleaf\SignIn\Application\SignIn;
use Mossyleaf\SignIn\Infrastructure\AccountsClient;
use Mossyleaf\SignIn\Infrastructure\AccountsConfiguration;
use Mossyleaf\SignIn\Infrastructure\AccountsSignIn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class AccountsClientTest extends TestCase
{
    public function testTheCodeIsExchangedForTheClaimsOfTheAccount(): void
    {
        $token = new JsonMockResponse(['access_token' => 'access-1', 'id_token' => 'id-1']);
        $userinfo = new JsonMockResponse(['sub' => 'account-1']);

        self::signIn($token, $userinfo);

        self::assertSame(['POST', 'https://accounts.test/token'], [$token->getRequestMethod(), $token->getRequestUrl()]);
        $body = $token->getRequestOptions()['body'] ?? null;
        self::assertIsString($body);
        parse_str($body, $form);
        self::assertSame([
            'grant_type' => 'authorization_code',
            'code' => 'code-1',
            'redirect_uri' => 'https://an-app.test/login/check',
            'code_verifier' => 'verifier-1',
            'client_id' => 'an-app',
            'client_secret' => 'secret',
        ], $form);
        self::assertSame(['GET', 'https://accounts.test/userinfo'], [$userinfo->getRequestMethod(), $userinfo->getRequestUrl()]);
        $headers = $userinfo->getRequestOptions()['headers'] ?? null;
        self::assertIsArray($headers);
        self::assertContains('Authorization: Bearer access-1', $headers);
    }

    public function testEveryClaimIsRead(): void
    {
        $signIn = self::signIn(
            new JsonMockResponse(['access_token' => 'access-1', 'id_token' => 'id-1']),
            new JsonMockResponse([
                'sub' => 'account-1',
                'email' => 'fern@example.com',
                'email_verified' => true,
                'name' => 'Fern',
                'preferred_username' => 'fern-moss',
                'zoneinfo' => 'Europe/Paris',
                'mossytrunk_workspace' => 'moss',
                'groups' => ['editors', 'testers'],
            ]),
        );

        self::assertEquals(new SignIn('account-1', 'fern@example.com', 'Fern', 'moss', true, 'fern-moss', 'Europe/Paris', ['editors', 'testers']), $signIn->command);
        self::assertSame('id-1', $signIn->idToken);
    }

    /** @param array<string, mixed> $claims */
    #[DataProvider('unusableClaims')]
    public function testAMissingOrUnusableClaimIsLeftOut(array $claims): void
    {
        $signIn = self::signIn(new JsonMockResponse(['access_token' => 'access-1']), new JsonMockResponse(['sub' => 'account-1', ...$claims]));

        self::assertEquals(new SignIn('account-1', null), $signIn->command);
        self::assertNull($signIn->idToken);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function unusableClaims(): iterable
    {
        yield 'missing' => [[]];
        yield 'blank' => [['email' => '', 'name' => '  ', 'preferred_username' => '', 'zoneinfo' => ' ', 'mossytrunk_workspace' => '']];
        yield 'not text' => [['email' => 1, 'name' => ['Fern'], 'preferred_username' => false, 'zoneinfo' => 2, 'mossytrunk_workspace' => []]];
        yield 'groups that are no list' => [['groups' => 'editors']];
        yield 'an address verified by anything but true' => [['email_verified' => 'true']];
    }

    public function testOnlyTheGroupsThatAreTextAreKept(): void
    {
        $signIn = self::signIn(new JsonMockResponse(['access_token' => 'access-1']), new JsonMockResponse(['sub' => 'account-1', 'groups' => [1, 'editors', null, 'testers']]));

        self::assertSame(['editors', 'testers'], $signIn->command->groups);
    }

    #[DataProvider('failures')]
    public function testAFailureOfTheAccountsServerRefusesTheSignIn(MockResponse ...$responses): void
    {
        try {
            self::signIn(...$responses);
            self::fail('The sign-in was accepted.');
        } catch (CustomUserMessageAuthenticationException $exception) {
            self::assertSame('login.failed', $exception->getMessageKey());
        }
    }

    /** @return iterable<string, list<MockResponse>> */
    public static function failures(): iterable
    {
        $token = static fn (): MockResponse => new JsonMockResponse(['access_token' => 'access-1']);

        yield 'code refused' => [new JsonMockResponse(['error' => 'invalid_grant'], ['http_code' => 400])];
        yield 'server unreachable' => [new MockResponse('', ['error' => 'Connection refused'])];
        yield 'answer that is not JSON' => [new MockResponse('<html>')];
        yield 'no access token' => [new JsonMockResponse(['id_token' => 'id-1'])];
        yield 'empty access token' => [new JsonMockResponse(['access_token' => '']), new JsonMockResponse(['sub' => 'account-1'])];
        yield 'claims refused' => [$token(), new JsonMockResponse(['error' => 'invalid_token'], ['http_code' => 401])];
        yield 'no account' => [$token(), new JsonMockResponse(['email' => 'fern@example.com'])];
        yield 'empty account' => [$token(), new JsonMockResponse(['sub' => ''])];
    }

    private static function signIn(MockResponse ...$responses): AccountsSignIn
    {
        $configuration = new AccountsConfiguration('an-app', 'secret', 'https://accounts.test/authorize', 'https://accounts.test/token', 'https://accounts.test/userinfo', 'https://accounts.test/end-session');

        return new AccountsClient(new MockHttpClient($responses), $configuration)->signIn('code-1', 'verifier-1', 'https://an-app.test/login/check');
    }
}
