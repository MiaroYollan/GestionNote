<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\AdminController;
use App\Controller\AdminEleveController;
use App\Controller\AuditLogController;
use App\Controller\ClasseController;
use App\Controller\DashboardController;
use App\Controller\ErrorController;
use App\Controller\EleveController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\PreferenceController;
use App\Controller\NoteController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\EleveMiddleware;
use App\Middleware\LanguageMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\StaffMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config, $app) {

    // ------------------------------------------------------------
    // 1. PAGES PUBLIQUES
    // ------------------------------------------------------------
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/acces-refuse', [ErrorController::class, 'forbidden']);

    $router->get('/login',     [AuthController::class, 'showLogin']);
    $router->post('/login',    [AuthController::class, 'login']);
    $router->get('/register',  [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/verifier-email', [AuthController::class, 'verifyEmail']);
    $router->get('/mot-de-passe-oublie', [AuthController::class, 'showPasswordResetRequest']);
    $router->post('/mot-de-passe-oublie', [AuthController::class, 'submitPasswordResetRequest']);
    $router->get('/reinitialiser-mot-de-passe/@token:[a-f0-9]{64}', [AuthController::class, 'showPasswordReset']);
    $router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'resetPassword']);

    // Évite l'erreur « favicon » dans la console
    $router->get('/favicon.ico', function () use ($app) {
        $response = $app->response();
        $response->status(204);
        $response->send();
    });

    // ------------------------------------------------------------
    // 2. PAGES RÉSERVÉES AUX UTILISATEURS CONNECTÉS
    // ------------------------------------------------------------
    $router->group('', function (Router $router) {

        $router->post('/logout',   [AuthController::class, 'logout']);
        $router->get('/preferences', [PreferenceController::class, 'index']);
        $router->post('/preferences', [PreferenceController::class, 'update']);
        $router->get('/dashboard', [DashboardController::class, 'index']);
        $router->get('/notes', [NoteController::class, 'index']);

        // API d'une fiche élève : le droit est vérifié par rôle dans le contrôleur.
        $router->get('/eleves/@id:[0-9]+', [EleveController::class, 'show']);

        // --- Réservé aux ÉLÈVES ---
        $router->group('', function (Router $router) {
            $router->get('/mes-notes', [DashboardController::class, 'mesNotes']);
        }, [EleveMiddleware::class]);

        $router->group('', function (Router $router) {
            $router->get('/alertes', [DashboardController::class, 'alertes']);
        }, [StaffMiddleware::class]);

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
            $router->get('/gestion', [AdminController::class, 'index']);
            $router->get('/corbeille', [AdminController::class, 'trash']);
            $router->post('/corbeille/restaurer', [AdminController::class, 'restoreTrashItem']);
            $router->post('/corbeille/supprimer', [AdminController::class, 'permanentlyDeleteTrashItem']);
            $router->get('/journal', [AuditLogController::class, 'index']);
            // Ancienne URL d'administration conservée pour les liens et clients existants.
            $router->get('/utilisateurs', [AdminController::class, 'index']);

            // CRUD des élèves (les chemins statiques précèdent le chemin avec identifiant).
            $router->get('/eleves', [AdminEleveController::class, 'index']);
            $router->get('/eleves/nouveau', [AdminEleveController::class, 'createForm']);
            $router->post('/eleves', [AdminEleveController::class, 'create']);
            $router->get('/eleves/@id:[0-9]+/fiche', [AdminEleveController::class, 'detail']);
            $router->get('/eleves/@id:[0-9]+/modifier', [AdminEleveController::class, 'editForm']);
            $router->post('/eleves/@id:[0-9]+/modifier', [AdminEleveController::class, 'update']);
            $router->get('/eleves/@id:[0-9]+/supprimer', [AdminEleveController::class, 'deleteConfirmation']);
            $router->post('/eleves/@id:[0-9]+/supprimer', [AdminEleveController::class, 'delete']);
            $router->get('/eleves/@id:[0-9]+/notes', [NoteController::class, 'show']);
            // Ancien chemin de consultation, conservé comme alias de la route /notes.
            $router->get('/eleves/@id:[0-9]+', [NoteController::class, 'show']);

            // Création, modification et suppression des classes et matières.
            $router->post('/classes', [AdminController::class, 'saveClasse']);
            $router->post('/classes/@id:[0-9]+', [AdminController::class, 'saveClasse']);
            $router->post('/classes/@id:[0-9]+/supprimer', [AdminController::class, 'deleteClasse']);
            $router->post('/matieres', [AdminController::class, 'saveMatiere']);
            $router->post('/matieres/@id:[0-9]+', [AdminController::class, 'saveMatiere']);
            $router->post('/matieres/@id:[0-9]+/supprimer', [AdminController::class, 'deleteMatiere']);

            // Ancien formulaire de modification encore utilisé par certains liens.
            $router->post('/eleves/@id:[0-9]+', [AdminController::class, 'updateEleve']);
        }, [AdminMiddleware::class]);

    }, [AuthMiddleware::class, LanguageMiddleware::class]);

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
