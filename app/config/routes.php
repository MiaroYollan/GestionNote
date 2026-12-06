<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \flight\Session $session
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use flight\Session;

$router->group('', function (Router $router) use ($config, $session) {
    $router->get('/', [HomeController::class, 'index']);

    // Authentification
    $router->get('/login',     [AuthController::class, 'showLogin']);
    $router->post('/login',    [AuthController::class, 'login']);
    $router->get('/register',  [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/logout',   [AuthController::class, 'logout']);

$router->get('/test-session', function () use ($session) {
    $count = (int) $session->get('test_session_counter', 0) + 1;
    $session->set('test_session_counter', $count);
    $session->commit();

    header('Content-Type: text/plain; charset=utf-8');
    echo 'compteur : ' . $count . "\n";
});

    $router->get('/test-db', function () {
        $db = Flight::db();

        $row = $db->fetchRow('SELECT sqlite_version() AS version');

        Flight::json([
            'success' => true,
            'message' => 'Connexion SQLite réussie',
            'version' => $row['version'],
        ]);
    });

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
