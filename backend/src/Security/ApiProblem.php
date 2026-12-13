<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;

/** Réponse d'erreur RFC 9457 pour les couches de sécurité, hors du sous-scripteur d'exceptions. */
final class ApiProblem
{
    public static function response(int $status, string $detail): JsonResponse
    {
        $response = new JsonResponse([
            'type' => 'about:blank',
            'title' => JsonResponse::$statusTexts[$status] ?? 'Error',
            'status' => $status,
            'detail' => $detail,
        ], $status);
        $response->headers->set('Content-Type', 'application/problem+json');

        return $response;
    }
}
