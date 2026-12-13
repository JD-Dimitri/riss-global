<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Toute requête d'écriture sur l'API (hors connexion) doit porter l'en-tête X-CSRF-Token
 * obtenu par GET /api/v1/auth/session. Complète le cookie SameSite=Lax.
 */
final class CsrfHeaderSubscriber implements EventSubscriberInterface
{
    private const SAFE = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private readonly CsrfTokenManagerInterface $csrf)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // Avant le pare-feu (priorité 8) : une requête sans jeton est refusée avant toute action.
        return [KernelEvents::REQUEST => ['onRequest', 16]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || \in_array($request->getMethod(), self::SAFE, true)) {
            return;
        }
        $path = $request->getPathInfo();
        if (!str_starts_with($path, '/api/') || '/api/v1/auth/login' === $path) {
            return;
        }
        $value = (string) $request->headers->get('X-CSRF-Token', '');
        if ('' === $value || !$request->hasPreviousSession()
            || !$this->csrf->isTokenValid(new CsrfToken(SessionPresenter::CSRF_ID, $value))) {
            $event->setResponse(ApiProblem::response(403, 'Jeton CSRF absent ou invalide.'));
        }
    }
}
