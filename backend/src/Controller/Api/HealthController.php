<?php

declare(strict_types=1);

namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Point de contrôle technique : disponibilité de l'API et de la base (CA01–CA02).
 */
final class HealthController
{
    public function __construct(
        private readonly Connection $connection,
        #[Autowire('%env(PUBLIC_BASE_URL)%')]
        private readonly string $publicBaseUrl,
    ) {
    }

    #[Route('/api/v1/health', name: 'api_v1_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $database = 'up';
        try {
            $this->connection->executeQuery('SELECT 1')->fetchOne();
        } catch (\Throwable) {
            $database = 'down';
        }

        return new JsonResponse(
            [
                'status' => 'up' === $database ? 'ok' : 'degraded',
                'service' => 'riss-global-api',
                'apiVersion' => 'v1',
                'database' => $database,
                'publicBaseUrl' => $this->publicBaseUrl,
            ],
            'up' === $database ? 200 : 503,
        );
    }
}
