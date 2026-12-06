<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use flight\net\Router;
use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Controller\EleveController;
use App\Middleware\AdminMiddleware;
use App\Middleware\StaffMiddleware;

// Dans votre groupe principal (celui qui a SecurityHeadersMiddleware) :

// Pages publiques
$router->get('/login',     [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->get('/register',  [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);

// Pages réservées aux connectés
$router->group('', function (Router $router) {

    $router->post('/logout', [AuthController::class, 'logout']);

    // Droits vérifiés dans le contrôleur (propriété des données)
    $router->get('/eleves/@id:[0-9]+', [EleveController::class, 'show']);

    // Réservé aux professeurs et admins
    $router->group('/saisie', function (Router $router) {
        // $router->get('/evaluations', ...);   // étape 6
    }, [StaffMiddleware::class]);

    // Réservé aux admins
    $router->group('/admin', function (Router $router) {
        // $router->get('/utilisateurs', ...);
    }, [AdminMiddleware::class]);

}, [AuthMiddleware::class]);