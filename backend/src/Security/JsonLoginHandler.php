<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/**
 * Réponses JSON de la connexion. L'échec renvoie un message unique, que l'adresse existe ou non.
 */
final class JsonLoginHandler implements AuthenticationSuccessHandlerInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(
        private readonly SessionPresenter $presenter,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): JsonResponse
    {
        $user = $token->getUser();
        \assert($user instanceof User);
        $this->em->persist(new AuditLog('auth.login', 'User', $user->getId()->toRfc4122(), $user->getEmail()));
        $this->em->flush();

        return new JsonResponse($this->presenter->present($user));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return ApiProblem::response(Response::HTTP_TOO_MANY_REQUESTS, 'Trop de tentatives de connexion. Réessayez plus tard.');
        }
        $detail = $exception instanceof CustomUserMessageAccountStatusException
            ? 'Connexion refusée.'
            : 'Identifiants invalides.';

        return ApiProblem::response(Response::HTTP_UNAUTHORIZED, $detail);
    }
}
