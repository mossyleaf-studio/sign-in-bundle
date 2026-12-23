<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Mossyleaf\SignIn\Presentation\SameOriginGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;

final class SameOriginGuardTest extends TestCase
{
    private const array CROSS_SITE = ['HTTP_SEC_FETCH_SITE' => 'cross-site'];

    public function testARefusalIsATranslatedProblem(): void
    {
        $response = self::answer('/api/items', 'POST', self::CROSS_SITE);

        self::assertSame(403, $response?->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        self::assertSame(['title' => 'Refused', 'status' => 403, 'detail' => 'Another origin.'], json_decode((string) $response->getContent(), true));
    }

    /** @param array<string, string> $server */
    #[DataProvider('otherOrigins')]
    public function testAWriteFromAnotherOriginIsRefused(array $server): void
    {
        self::assertSame(403, self::answer('/api/items', 'POST', $server)?->getStatusCode());
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function otherOrigins(): iterable
    {
        yield 'cross-site' => [self::CROSS_SITE];
        yield 'same site, another origin' => [['HTTP_SEC_FETCH_SITE' => 'same-site']];
        yield 'same site, whatever Origin says' => [['HTTP_SEC_FETCH_SITE' => 'same-site', 'HTTP_ORIGIN' => 'http://localhost']];
        yield 'Origin of another host' => [['HTTP_ORIGIN' => 'https://evil.example']];
        yield 'Origin of another scheme' => [['HTTP_ORIGIN' => 'https://localhost']];
        yield 'opaque Origin' => [['HTTP_ORIGIN' => 'null']];
    }

    /** @param array<string, string> $server */
    #[DataProvider('sameOrigins')]
    public function testAWriteFromTheAppPasses(array $server): void
    {
        self::assertNull(self::answer('/api/items', 'POST', $server));
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function sameOrigins(): iterable
    {
        yield 'no header' => [[]];
        yield 'same-origin' => [['HTTP_SEC_FETCH_SITE' => 'same-origin']];
        yield 'typed address' => [['HTTP_SEC_FETCH_SITE' => 'none']];
        yield 'own Origin' => [['HTTP_ORIGIN' => 'http://localhost']];
    }

    #[DataProvider('apiPaths')]
    public function testEveryApiPathIsGuarded(string $path): void
    {
        self::assertSame(403, self::answer($path, 'POST', self::CROSS_SITE)?->getStatusCode());
    }

    /** @return iterable<array{string}> */
    public static function apiPaths(): iterable
    {
        yield ['/api/items'];
        yield ['/%61pi/items'];
        yield ['/api%2Fitems'];
        yield ['/beta/api/items'];
        yield ['/bet%61/api/items'];
    }

    #[DataProvider('otherPaths')]
    public function testOtherPathsAreLeftToTheApp(string $path): void
    {
        self::assertNull(self::answer($path, 'POST', self::CROSS_SITE));
    }

    /** @return iterable<array{string}> */
    public static function otherPaths(): iterable
    {
        yield ['/logout'];
        yield ['/apiary/items'];
        yield ['/shop/api/items'];
    }

    #[DataProvider('writeMethods')]
    public function testEveryWriteIsGuarded(string $method): void
    {
        self::assertSame(403, self::answer('/api/items', $method, self::CROSS_SITE)?->getStatusCode());
    }

    /** @return iterable<array{string}> */
    public static function writeMethods(): iterable
    {
        yield ['POST'];
        yield ['PUT'];
        yield ['PATCH'];
        yield ['DELETE'];
    }

    #[DataProvider('safeMethods')]
    public function testASafeMethodPasses(string $method): void
    {
        self::assertNull(self::answer('/api/items', $method, self::CROSS_SITE));
    }

    /** @return iterable<array{string}> */
    public static function safeMethods(): iterable
    {
        yield ['GET'];
        yield ['HEAD'];
        yield ['OPTIONS'];
    }

    public function testASubRequestPasses(): void
    {
        self::assertNull(self::answer('/api/items', 'POST', self::CROSS_SITE, HttpKernelInterface::SUB_REQUEST));
    }

    /** @param array<string, string> $server */
    private static function answer(string $path, string $method, array $server, int $type = HttpKernelInterface::MAIN_REQUEST): ?Response
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['problem.cross_origin.title' => 'Refused', 'problem.cross_origin.detail' => 'Another origin.'], 'en');
        $event = new RequestEvent(self::createStub(HttpKernelInterface::class), Request::create($path, $method, server: $server), $type);

        new SameOriginGuard($translator)($event);

        return $event->getResponse();
    }
}
