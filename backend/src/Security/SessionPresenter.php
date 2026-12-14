<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** État de session exposé au frontend : identité, rôles et jeton CSRF des requêtes d'écriture. */
final class SessionPresenter
{
    public const CSRF_ID = 'riss-api';

    public function __construct(private readonly CsrfTokenManagerInterface $csrf)
    {
    }

    /** @return array<string, mixed> */
    public function present(?User $user): array
    {
        if (null === $user) {
            return ['authenticated' => false, 'user' => null, 'csrfToken' => null];
        }

        return [
            'authenticated' => true,
            'user' => [
                'email' => $user->getEmail(),
                'displayName' => $user->getDisplayName(),
                'roles' => $user->getRoles(),
            ],
            'csrfToken' => $this->csrf->getToken(self::CSRF_ID)->getValue(),
        ];
    }
}
