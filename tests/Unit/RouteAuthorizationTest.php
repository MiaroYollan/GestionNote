<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\EleveMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\StaffMiddleware;
use App\Controller\EleveController;
use App\Utils\Config;
use flight\Engine;
use flight\net\Router;
use PHPUnit\Framework\TestCase;

class RouteAuthorizationTest extends TestCase
{
    /** @return array<int, \flight\net\Route> */
    private function registeredRoutes(): array
    {
        $router = new Router();
        $app = new Engine();
        $config = new Config(['database' => ['driver' => '']]);

        require dirname(__DIR__, 2) . '/app/config/routes.php';

        return $router->getRoutes();
    }

    public function testProtectedRoutesRequireAuthenticationAndCorrectRole(): void
    {
        $registeredRoutes = $this->registeredRoutes();
        $routes = [];
        $publicRoutes = [
            '/',
            '/login',
            '/register',
            '/mot-de-passe-oublie',
            '/reinitialiser-mot-de-passe/@token:[a-f0-9]{64}',
            '/reinitialiser-mot-de-passe',
            '/favicon.ico',
            '/posts',
            '/posts/@id:[0-9]+',
            '/api/posts',
            '/api/posts/@id:[0-9]+',
        ];

        foreach ($registeredRoutes as $route) {
            $routes[$route->pattern] = $route;
            self::assertContains(SecurityHeadersMiddleware::class, $route->middleware);
            if (!in_array($route->pattern, $publicRoutes, true)) {
                self::assertContains(
                    AuthMiddleware::class,
                    $route->middleware,
                    'Route lacks authentication middleware: ' . $route->pattern
                );
            }
        }

        $expected = [
            '/dashboard' => [SecurityHeadersMiddleware::class, AuthMiddleware::class],
            '/notes' => [SecurityHeadersMiddleware::class, AuthMiddleware::class],
            '/logout' => [SecurityHeadersMiddleware::class, AuthMiddleware::class],
            '/mes-notes' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                EleveMiddleware::class,
            ],
            '/saisie/evaluations' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                StaffMiddleware::class,
            ],
            '/prof/classes' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                StaffMiddleware::class,
            ],
            '/prof/classes/@id:[0-9]+' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                StaffMiddleware::class,
            ],
            '/prof/eleves/@id:[0-9]+' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                StaffMiddleware::class,
            ],
            '/admin/utilisateurs' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                AdminMiddleware::class,
            ],
            '/admin/eleves/@id:[0-9]+' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
                AdminMiddleware::class,
            ],
            '/eleves/@id:[0-9]+' => [
                SecurityHeadersMiddleware::class,
                AuthMiddleware::class,
            ],
        ];

        foreach ($expected as $pattern => $middleware) {
            self::assertArrayHasKey($pattern, $routes, 'Missing protected route: ' . $pattern);
            self::assertSame($middleware, $routes[$pattern]->middleware, $pattern);
        }

        self::assertSame(
            [EleveController::class, 'show'],
            $routes['/eleves/@id:[0-9]+']->callback
        );

        // L'espace professeur est en lecture seule : plus de création / modification / retrait d'élève.
        foreach ($registeredRoutes as $route) {
            if (strpos($route->pattern, '/prof/') === 0) {
                self::assertNotContains('POST', $route->methods, $route->pattern);
            }
        }
    }

    public function testLoginAndRegistrationRemainPublic(): void
    {
        $routes = $this->registeredRoutes();

        foreach ([
            '/login' => ['GET', 'POST'],
            '/register' => ['GET', 'POST'],
            '/mot-de-passe-oublie' => ['GET', 'POST'],
        ] as $path => $methods) {
            $matchingRoutes = array_values(array_filter(
                $routes,
                static function ($route) use ($path): bool {
                    return $route->pattern === $path;
                }
            ));

            self::assertCount(2, $matchingRoutes, 'Expected GET and POST routes for ' . $path);
            $registeredMethods = [];
            foreach ($matchingRoutes as $route) {
                self::assertSame([SecurityHeadersMiddleware::class], $route->middleware);
                $registeredMethods[] = $route->methods[0];
            }

            sort($registeredMethods);
            sort($methods);
            self::assertSame($methods, $registeredMethods);
        }
    }

    public function testPasswordResetRoutesArePublic(): void
    {
        $expected = [
            '/reinitialiser-mot-de-passe/@token:[a-f0-9]{64}' => 'GET',
            '/reinitialiser-mot-de-passe' => 'POST',
        ];
        foreach ($this->registeredRoutes() as $route) {
            if (!isset($expected[$route->pattern])) {
                continue;
            }
            self::assertSame($expected[$route->pattern], $route->methods[0]);
            self::assertSame([SecurityHeadersMiddleware::class], $route->middleware);
            unset($expected[$route->pattern]);
        }
        self::assertSame([], $expected, 'All password reset routes must be registered publicly.');
    }
}
