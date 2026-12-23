<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Presentation;

use Mossyleaf\SignIn\Application\SingleSignOn;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

#[AsEventListener(event: LogoutEvent::class, priority: 128, dispatcher: 'security.event_dispatcher.main')]
final readonly class SignOutOfAccounts
{
    public function __construct(private SingleSignOn $singleSignOn)
    {
    }

    public function __invoke(LogoutEvent $event): void
    {
        $event->setResponse(new RedirectResponse($this->singleSignOn->signOutUrl()));
    }
}
