<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\ClasseController;
use App\Controller\DashboardController;
use App\Controller\EleveController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\NoteController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\EleveMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\StaffMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config, $app) {

    // ------------------------------------------------------------
    // 1. PAGES PUBLIQUES
    // ------------------------------------------------------------
    $router->get('/', [HomeController::class, 'index']);

    $router->get('/login',     [AuthController::class, 'showLogin']);
    $router->post('/login',    [AuthController::class, 'login']);
    $router->get('/register',  [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);

    // Évite l'erreur « favicon » dans la console
    $router->get('/favicon.ico', function () use ($app) {
        $app->response()->status(204)->send();
    });

    // ------------------------------------------------------------
    // 2. PAGES RÉSERVÉES AUX UTILISATEURS CONNECTÉS
    // ------------------------------------------------------------
    $router->group('', function (Router $router) {

        $router->post('/logout',   [AuthController::class, 'logout']);
        $router->get('/dashboard', [DashboardController::class, 'index']);
        $router->get('/notes', [NoteController::class, 'index']);

        // API d'une fiche élève : le droit est vérifié par rôle dans le contrôleur.
        $router->get('/eleves/@id:[0-9]+', [EleveController::class, 'show']);

        // --- Réservé aux ÉLÈVES ---
        $router->group('', function (Router $router) {
            $router->get('/mes-notes', [DashboardController::class, 'mesNotes']);
        }, [EleveMiddleware::class]);

        // --- Réservé aux PROFESSEURS et ADMINS (lecture seule : classes -> élèves -> fiche) ---
        $router->group('/prof', function (Router $router) {
            $router->get('/classes', [ClasseController::class, 'index']);
            $router->get('/classes/@id:[0-9]+', [ClasseController::class, 'show']);
            $router->get('/eleves/@id:[0-9]+', [EleveController::class, 'detail']);
        }, [StaffMiddleware::class]);

        $router->group('/saisie', function (Router $router) {
            $router->get('/evaluations', function () {
                echo 'Espace de saisie (professeurs et admins)';
            });
        }, [StaffMiddleware::class]);

        // --- Réservé aux ADMINS ---
        $router->group('/admin', function (Router $router) {
            // Routes de test, à remplacer par la vraie administration
            $router->get('/utilisateurs', function () {
                echo 'Espace administration';
            });
            
        }, [AdminMiddleware::class]);
        $router->group('/admin/eleves', function(Router $router){
            $router->get('/@id:[0-9]+',[NoteController::class, 'show']);
        }, [AdminMiddleware::class]);

    }, [AuthMiddleware::class]);

    // ------------------------------------------------------------
    // 3. DÉMO POSTS (seulement si la base est activée)
    // ------------------------------------------------------------
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }

}, [SecurityHeadersMiddleware::class]);
