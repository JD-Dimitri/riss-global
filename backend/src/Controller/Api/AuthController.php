<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Security\SessionPresenter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Session de l'espace de rédaction. La connexion et la déconnexion sont traitées par le pare-feu. */
#[Route('/api/v1/auth')]
final class AuthController
{
    public function __construct(private readonly SessionPresenter $presenter)
    {
    }

    #[Route('/session', name: 'api_v1_auth_session', methods: ['GET'])]
    public function session(#[CurrentUser] ?User $user): JsonResponse
    {
        $response = new JsonResponse($this->presenter->present($user));
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/login', name: 'api_v1_auth_login', methods: ['POST'])]
    public function login(): never
    {
        // Atteint seulement si la requête n'est pas du JSON valide : json_login traite les autres cas.
        throw new BadRequestHttpException('Requête de connexion invalide : JSON attendu avec email et password.');
    }

    #[Route('/logout', name: 'api_v1_auth_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par le pare-feu.');
    }
}
