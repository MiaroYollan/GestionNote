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
        }

        $eleveId = (int) $eleve_id;
        if ($eleveId < 1) {
            $this->app->halt(404, 'Élève introuvable.');
        }

        $model = new NoteModel($this->db);
        $allNotes = $model->getDetailsForEleve($eleveId);

        $filterValues = ['classe' => [], 'matiere' => [], 'evaluation' => [], 'statut' => []];
        foreach ($allNotes as $note) {
            $classe = (string) $note['classe'];
            $matiere = (string) $note['matiere'];
            $evaluation = (string) $note['evaluation'];
            $statut = (int) $note['absent'] === 1
                ? 'Absent'
                : ($note['note_id'] === null || $note['note_sur_20'] === null ? 'Non noté' : 'Noté');
            $filterValues['classe'][$classe] = $classe;
            $filterValues['matiere'][$matiere] = $matiere;
            $filterValues['evaluation'][$evaluation] = $evaluation;
            $filterValues['statut'][$statut] = $statut;
        }
        $filterOptions = array_map('array_values', $filterValues);

        $requestedFilters = [
            'classe'     => $this->app->request()->query->classe ?? '',
            'matiere'    => $this->app->request()->query->matiere ?? '',
            'evaluation' => $this->app->request()->query->evaluation ?? '',
            'statut'     => $this->app->request()->query->statut ?? '',
        ];
        $selectedFilters = [];
        foreach ($requestedFilters as $key => $value) {
            $selectedFilters[$key] = is_string($value) && in_array($value, $filterOptions[$key], true)
                ? $value
                : '';
        }

        $totalNotes = count($allNotes);
        $notes = array_values(array_filter($allNotes, static function ($note) use ($selectedFilters): bool {
            $statut = (int) $note['absent'] === 1
                ? 'Absent'
                : ($note['note_id'] === null || $note['note_sur_20'] === null ? 'Non noté' : 'Noté');

            return ($selectedFilters['classe'] === '' || $note['classe'] === $selectedFilters['classe'])
                && ($selectedFilters['matiere'] === '' || $note['matiere'] === $selectedFilters['matiere'])
                && ($selectedFilters['evaluation'] === '' || $note['evaluation'] === $selectedFilters['evaluation'])
                && ($selectedFilters['statut'] === '' || $statut === $selectedFilters['statut']);
        }));

        $csrf = $this->csrf();
        $content = $this->app->view()->fetch('admin/noteEleve', [
            'notes'         => $notes,
            'totalNotes'    => $totalNotes,
            'filterOptions' => $filterOptions,
            'filters'       => $selectedFilters,
            'base'          => rtrim($this->app->request()->base, '/'),
            'eleveId'       => $eleveId,
            'eleveName'     => $allNotes === [] ? ($model->getEleveName($eleveId) ?? 'l’élève') : (string) $allNotes[0]['eleve'],
        ]);

        $this->app->render('layout', [
            'title'   => 'Notes de l’élève',
            'page'    => 'notes',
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
