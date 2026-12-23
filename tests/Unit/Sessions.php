<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Tests\Unit;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class Sessions
{
    public static function requestStack(string $url = 'https://an-app.test/login'): RequestStack
    {
        $request = Request::create($url);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return new RequestStack([$request]);
    }
}
