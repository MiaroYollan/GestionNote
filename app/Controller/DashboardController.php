<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\DashboardModel;

final class DashboardController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private AccessPolicy $policy;

    public function __construct(Engine $app, SimplePdo $db, Session $session, AccessPolicy $policy)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->policy = $policy;
    }

    public function index(): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->halt(403, 'Accès refusé.');
            return;
        }

        switch ($user['role'] ?? null) {
            case 'eleve':
                $this->dashboardEleve($user);
                break;
            case 'professeur':
                $this->app->render('dashboard/professeur', ['user' => $user, 'csrf' => $this->csrf()]);
                break;
            case 'admin':
                $this->dashboardAdmin($user);
                break;
            default:
                $this->app->halt(403, 'Accès refusé.');
        }
    }

    public function mesNotes(): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect('/login');
            return;
        }
        if (($user['role'] ?? null) !== 'eleve') {
            $this->app->halt(403, 'Accès réservé aux élèves.');
            return;
        }

        // L'identifiant de l'élève vient de la session, jamais de l'URL
        $eleveId = $this->policy->eleveIdOf($user);
        if ($eleveId === null) {
            $this->app->halt(404, 'Aucune fiche élève liée à ce compte.');
            return;
        }

        $notes = $this->db->fetchAll(
            'SELECT matiere, evaluation, date_evaluation, valeur, bareme, note_sur_20, absent
             FROM v_notes_detail
             WHERE eleve_id = ?
             ORDER BY date_evaluation DESC',
            [$eleveId]
        );

        $csrf = $this->csrf();
        $content = $this->app->view()->fetch('eleve/mes_note', [
            'notes' => $notes,
            'base'  => rtrim($this->app->request()->base, '/'),
        ]);

        $this->app->render('layout', [
            'title'   => 'Mes notes',
            'page'    => 'notes',
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
        ]);
    }

    /** @param array<string, mixed> $user */
    private function dashboardAdmin(array $user): void
    {
        $model = new DashboardModel($this->db);
        $perPage = 10;
        $totalNotes = $model->getTotalMoyennes();
        $totalPages = max(1, (int) ceil($totalNotes / $perPage));
        $requestedPage = filter_var($this->app->request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) ? max(1, $requestedPage) : 1;
        $page = min($page, $totalPages);
        $notes = $model->getAllMoyennes($perPage, ($page - 1) * $perPage);

        $csrf = $this->csrf();

        $content = $this->app->view()->fetch('dashboard/admin', [
            'user'  => $user,
            'notes' => $notes,
            'totalNotes'  => $totalNotes,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'csrf'  => $csrf,
            'base'  => rtrim($this->app->request()->base, '/'),
        ]);
        $this->app->render('layout', [
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
        ]);
    }
    /** @param array<string, mixed> $user */
    private function dashboardEleve(array $user): void
    {
        $eleveId = $this->policy->eleveIdOf($user);
        if ($eleveId === null) {
            $this->app->halt(404, 'Aucune fiche élève liée à ce compte.');
            return;
        }

        $moyennes = $this->db->fetchAll(
            'SELECT matiere, moyenne_matiere, periode_id
             FROM v_moyennes_matiere
             WHERE eleve_id = ?
             ORDER BY matiere',
            [$eleveId]
        );

        $generale = $this->db->fetchRow(
            'SELECT moyenne_generale, rang
             FROM v_moyennes_generales
             WHERE eleve_id = ?
             ORDER BY periode_id DESC
             LIMIT 1',
            [$eleveId]
        );

        $csrf = $this->csrf();

        $content = $this->app->view()->fetch('dashboard/eleve', [
            'user'     => $user,
            'moyennes' => $moyennes,
            'generale' => $generale,
        ]);

        $this->app->render('layout', [
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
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
