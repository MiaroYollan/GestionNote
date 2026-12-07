<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\NoteModel;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class NoteController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }
    public function index(): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect('/login');
            return;
        }

        $this->app->redirect(($user['role'] ?? null) === 'eleve' ? '/mes-notes' : '/dashboard');
    }
    public function show(string $eleve_id): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect('/login');
            return;
        }

        if (($user['role'] ?? null) !== 'admin') {
            $this->app->halt(403, 'Vous n\'êtes pas autorisé à accéder à cette page.');
            return;
        }

        $eleveId = (int) $eleve_id;
        if ($eleveId < 1) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }

        $model = new NoteModel($this->db);
        $notes = $model->eq('eleve_id', $eleveId)
            ->orderByColumn('date_evaluation', 'DESC')
            ->findAll();

        $csrf = $this->csrf();
        $base = rtrim($this->app->request()->base, '/');
        $content = $this->app->view()->fetch('admin/noteEleve', [
            'notes' => $notes,
            'base'  => $base,
        ]);

        $this->app->render('layout', [
            'title'   => 'Notes de l’élève',
            'page'    => 'notes',
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
            'base'    => $base,
        ]);
    }

    private function csrf(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }
}
