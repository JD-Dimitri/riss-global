<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Yaml\Yaml;

/** Chaque route /api/v1 est documentée dans docs/openapi.yaml, et inversement. */
final class OpenApiContractTest extends KernelTestCase
{
    public function testEveryApiRouteIsDocumented(): void
    {
        $file = \dirname(__DIR__, 3).'/docs/openapi.yaml';
        if (!is_file($file)) {
            self::markTestSkipped('docs/openapi.yaml absent (image Docker)');
        }
        $spec = Yaml::parseFile($file);
        \assert(\is_array($spec) && \is_array($spec['paths']));
        $documented = array_keys($spec['paths']);
        sort($documented);

        self::bootKernel();
        $router = self::getContainer()->get(RouterInterface::class);
        \assert($router instanceof RouterInterface);
        $routes = [];
        foreach ($router->getRouteCollection() as $route) {
            $path = $route->getPath();
            if (str_starts_with($path, '/api/v1/')) {
                $routes[] = preg_replace('/\{(\w+)\}/', '{$1}', substr($path, \strlen('/api/v1')));
            }
        }
        $routes = array_values(array_unique($routes));
        sort($routes);

        self::assertSame($documented, $routes);
    }
}
