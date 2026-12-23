<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Mossyleaf\SignIn\Presentation\ApiPreload;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiPreloadTest extends TestCase
{
    public function testTheAnswersAreKeyedByAddress(): void
    {
        self::assertSame('{"/api/items":[1,2],"/api/events?page=2":{"total":0}}', self::json(Sessions::requestStack(), [
            '/api/items' => new Response('[1,2]'),
            '/api/events?page=2' => new Response('{"total":0}'),
        ]));
    }

    public function testAnAnswerCannotCloseTheScriptOfThePage(): void
    {
        self::assertSame('{"/api/items":"\u003C/script>"}', self::json(Sessions::requestStack(), ['/api/items' => new Response('"</script>"')]));
    }

    public function testARefusedOrUnreadableAnswerIsLeftOut(): void
    {
        self::assertSame('{"/api/items":[]}', self::json(Sessions::requestStack(), [
            '/api/refused' => new Response('{}', 403),
            '/api/page' => new Response('<html>'),
            '/api/items' => new Response('[]'),
        ]));
    }

    public function testNothingIsPreloadedOutsideARequest(): void
    {
        self::assertSame('{}', self::json(new RequestStack(), ['/api/items' => new Response('[]')]));
    }

    public function testTheApiIsAskedInTheNameOfTheVisitor(): void
    {
        $page = Sessions::requestStack('https://an-app.test:8443/orders');
        $page->getMainRequest()?->cookies->set('REMEMBERME', 'token');
        $page->getMainRequest()?->setLocale('fr');
        $asked = [];
        $kernel = self::createStub(HttpKernelInterface::class);
        $kernel->method('handle')->willReturnCallback(static function (Request $request, int $type) use (&$asked): Response {
            $asked[] = [
                $type,
                $request->getMethod(),
                $request->getRequestUri(),
                $request->getHttpHost(),
                $request->headers->get('Accept'),
                $request->cookies->all(),
                $request->getLocale(),
                $request->getSession(),
            ];

            return new Response('[]');
        });

        new ApiPreload($page, $kernel)->json(['/api/items?page=2']);

        self::assertSame([[
            HttpKernelInterface::SUB_REQUEST,
            'GET',
            '/api/items?page=2',
            'an-app.test:8443',
            'application/json',
            ['REMEMBERME' => 'token'],
            'fr',
            $page->getSession(),
        ]], $asked);
    }

    public function testAPageWithoutSessionIsPreloadedToo(): void
    {
        self::assertSame('{"/api/items":[]}', self::json(new RequestStack([Request::create('https://an-app.test/')]), ['/api/items' => new Response('[]')]));
    }

    /** @param array<string, Response> $answers */
    private static function json(RequestStack $requests, array $answers): string
    {
        $kernel = self::createStub(HttpKernelInterface::class);
        $kernel->method('handle')->willReturnCallback(static fn (Request $request): Response => $answers[$request->getRequestUri()]);

        return new ApiPreload($requests, $kernel)->json(array_keys($answers));
    }
}
