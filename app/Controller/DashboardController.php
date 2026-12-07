<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\DashboardModel;
use App\Model\NoteModel;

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

        switch ($user['role']) {
            case 'eleve':
                $this->dashboardEleve($user);
                break;
            case 'professeur':
                $this->app->render('dashboard/professeur', ['user' => $user, 'csrf' => $this->csrf()]);
                break;
            default:
                $this->dashboardAdmin($user);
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
        }

        // L'identifiant de l'élève vient de la session, jamais de l'URL
        $eleveId = $this->policy->eleveIdOf($user);
        if ($eleveId === null) {
            $this->app->halt(404, 'Aucune fiche élève liée à ce compte.');
            return;
        }

        $allNotes = (new NoteModel($this->db))->getDetailsForEleve($eleveId);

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
        $content = $this->app->view()->fetch('eleve/mes_note', [
            'notes'         => $notes,
            'totalNotes'    => $totalNotes,
            'filterOptions' => $filterOptions,
            'filters'       => $selectedFilters,
            'base'          => rtrim($this->app->request()->base, '/'),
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
        $classes = $model->getClasses();
        $requestedClass = $this->app->request()->query->classe ?? '';
        $classeId = null;
        if (is_string($requestedClass)) {
            foreach ($classes as $classOption) {
                if ((string) $classOption['id'] === $requestedClass) {
                    $classeId = (int) $classOption['id'];
                    break;
                }
            }
        }
        $perPage = 10;
        $totalNotes = $model->getTotalMoyennes($classeId);
        $totalPages = max(1, (int) ceil($totalNotes / $perPage));
        $requestedPage = filter_var($this->app->request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) ? max(1, $requestedPage) : 1;
        $page = min($page, $totalPages);
        $notes = $model->getAllMoyennes($perPage, ($page - 1) * $perPage, $classeId);

        $csrf = $this->csrf();

        $content = $this->app->view()->fetch('dashboard/admin', [
            'user'  => $user,
            'notes' => $notes,
            'totalNotes'  => $totalNotes,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'filterOptions' => ['classe' => $classes],
            'filters' => ['classe' => $classeId === null ? '' : (string) $classeId],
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

        $model = new DashboardModel($this->db);
        $allMoyennes = $model->getMoyennesEleve($eleveId);

        $filterValues = [];
        foreach ($allMoyennes as $moyenne) {
            $matiere = (string) $moyenne['matiere'];
            $filterValues[$matiere] = $matiere;
        }
        $filterOptions = ['matiere' => array_values($filterValues)];
        $requestedMatiere = $this->app->request()->query->matiere ?? '';
        $selectedMatiere = is_string($requestedMatiere) && in_array($requestedMatiere, $filterOptions['matiere'], true)
            ? $requestedMatiere
            : '';
        $totalMoyennes = count($allMoyennes);
        $moyennes = array_values(array_filter($allMoyennes, static function ($moyenne) use ($selectedMatiere): bool {
            return $selectedMatiere === '' || $moyenne['matiere'] === $selectedMatiere;
        }));

        $generale = $model->getMoyenneGeneraleEleve($eleveId);

        $csrf = $this->csrf();

        $content = $this->app->view()->fetch('dashboard/eleve', [
            'user'          => $user,
            'moyennes'      => $moyennes,
            'totalMoyennes' => $totalMoyennes,
            'filterOptions' => $filterOptions,
            'filters'       => ['matiere' => $selectedMatiere],
            'base'          => rtrim($this->app->request()->base, '/'),
            'generale'      => $generale,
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
