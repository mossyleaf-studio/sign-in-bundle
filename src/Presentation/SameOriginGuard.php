<?php

declare(strict_types=1);

namespace Mossyleaf\SignIn\Presentation;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final readonly class SameOriginGuard
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest()
            || 1 !== preg_match('#^/(?:beta/)?api/#', rawurldecode($request->getPathInfo()))
            || \in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return;
        }

        $fetchSite = $request->headers->get('Sec-Fetch-Site');
        $origin = $request->headers->get('Origin');

        $sameOrigin = null !== $fetchSite
            ? \in_array($fetchSite, ['same-origin', 'none'], true)
            : null === $origin || $origin === $request->getSchemeAndHttpHost();

        if (!$sameOrigin) {
            $event->setResponse(new JsonResponse([
                'title' => $this->translator->trans('problem.cross_origin.title'),
                'status' => Response::HTTP_FORBIDDEN,
                'detail' => $this->translator->trans('problem.cross_origin.detail'),
            ], Response::HTTP_FORBIDDEN, ['Content-Type' => 'application/problem+json']));
        }
    }
}
