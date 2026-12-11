<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\ClasseModel;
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
        if (!is_array($user)) {
            $this->app->halt(403, 'Accès refusé.');
            return;
        }

        switch ($user['role'] ?? null) {
            case 'eleve':
                $this->dashboardEleve($user);
                break;
            case 'professeur':
                $this->dashboardProfesseur($user);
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
            $this->renderMissingStudentProfile($user, 'dashboard', 'Tableau de bord');
            return;
        }

        $noteModel = new NoteModel($this->db);
        $allNotes = $noteModel->getDetailsForEleve($eleveId);
        $history = $noteModel->getHistoryForEleve($eleveId);
        $filterOptions = $this->noteFilterOptions($allNotes);
        $filters = $this->selectedNoteFilters($filterOptions);
        $notes = $this->filterNotes($allNotes, $filters);
        $query = $this->app->request()->query->q ?? '';
        $query = is_string($query) ? trim(mb_substr($query, 0, 100)) : '';
        if ($query !== '') {
            $needle = mb_strtolower($query);
            $notes = array_values(array_filter($notes, static function ($note) use ($needle): bool {
                $text = mb_strtolower(implode(' ', [(string) ($note['classe'] ?? ''), (string) ($note['matiere'] ?? ''), (string) ($note['evaluation'] ?? '')]));
                return mb_strpos($text, $needle) !== false;
            }));
        }
        $sort = $this->app->request()->query->tri ?? 'date';
        $sort = is_string($sort) && in_array($sort, ['classe', 'matiere', 'evaluation', 'date', 'note'], true) ? $sort : 'date';
        $sortKeys = ['classe' => 'classe', 'matiere' => 'matiere', 'evaluation' => 'evaluation', 'date' => 'date_evaluation', 'note' => 'note_sur_20'];
        $sortKey = $sortKeys[$sort];
        usort($notes, static function ($a, $b) use ($sortKey, $sort): int {
            $left = $a[$sortKey] ?? null; $right = $b[$sortKey] ?? null;
            $cmp = is_numeric($left) && is_numeric($right) ? (float) $left <=> (float) $right : strcasecmp((string) $left, (string) $right);
            return in_array($sort, ['date', 'note'], true) ? -$cmp : $cmp;
        });

        $csrf = $this->csrf();
        $base = rtrim((string) $this->app->request()->base, '/');
        $content = $this->app->view()->fetch('eleve/mes_note', [
            'notes' => $notes,
            'totalNotes' => count($allNotes),
            'history' => $history,
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'query' => $query,
            'sort' => $sort,
            'base'  => $base,
        ]);

        $this->app->render('layout', [
            'title'   => 'Mes notes',
            'page'    => 'notes',
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
            'base'    => $base,
        ]);
    }

    public function alertes(): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect('/login');
            return;
        }

        $role = $user['role'] ?? null;
        if (!in_array($role, ['admin', 'professeur'], true)) {
            $this->app->halt(403, 'Accès réservé au personnel.');
            return;
        }

        $classeIds = null;
        if ($role === 'professeur') {
            $classeIds = array_map(static function ($class): int {
                return (int) $class['id'];
            }, $this->policy->classesFor($user));
        }

        $model = new DashboardModel($this->db);
        $perPage = 10;
        $lowAverageCount = $model->getLowAverageCount($classeIds);
        $overdueEvaluationCount = $model->getOverdueEvaluationCount($classeIds);
        $requestedType = $this->app->request()->query->type ?? 'moyennes';
        $type = is_string($requestedType) && in_array($requestedType, ['moyennes', 'evaluations'], true)
            ? $requestedType
            : 'moyennes';
        $requestedEvaluationId = filter_var($this->app->request()->query->evaluation ?? null, FILTER_VALIDATE_INT);
        $evaluationId = $type === 'evaluations' && is_int($requestedEvaluationId) && $requestedEvaluationId > 0
            ? $requestedEvaluationId
            : null;
        $isEvaluationDetail = $type === 'evaluations' && $evaluationId !== null;
        $total = $type === 'moyennes' ? $lowAverageCount : $overdueEvaluationCount;
        $totalPages = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($this->app->request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = min(max(1, is_int($requestedPage) ? $requestedPage : 1), $totalPages);
        $students = [];
        $evaluations = [];
        if ($type === 'moyennes') {
            $students = $model->getLowAverageStudents($classeIds, $perPage, ($page - 1) * $perPage);
        } elseif ($isEvaluationDetail) {
            $students = $model->getOverdueEvaluationStudents($evaluationId, $classeIds);
            $total = count($students);
            $totalPages = 1;
            $page = 1;
        } else {
            $evaluations = $model->getOverdueEvaluations($classeIds, $perPage, ($page - 1) * $perPage);
        }
        $base = rtrim((string) $this->app->request()->base, '/');

        $content = $this->app->view()->fetch('dashboard/alertes', [
            'user' => $user,
            'students' => $students,
            'evaluations' => $evaluations,
            'type' => $type,
            'evaluationId' => $evaluationId,
            'lowAverageCount' => $lowAverageCount,
            'overdueEvaluationCount' => $overdueEvaluationCount,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'base' => $base,
        ]);
        $this->app->render('layout', [
            'title' => 'Alertes',
            'page' => 'alertes',
            'user' => $user,
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $base,
            'hideSearch' => true,
        ]);
    }

    /** @param array<string, mixed> $user */
    private function dashboardProfesseur(array $user): void
    {
        $classIds = array_map(static function ($class): int {
            return (int) $class['id'];
        }, $this->policy->classesFor($user));
        $classes = (new ClasseModel($this->db))->summaries(
            $classIds,
            $this->policy->professeurIdOf($user) ?? 0
        );
        $query = $this->searchDashboardQuery();
        $sort = $this->dashboardSort(['classe', 'niveau', 'effectif', 'evaluations', 'moyenne'], 'classe');
        $direction = $this->dashboardDirection();
        $dashboardModel = new DashboardModel($this->db);
        $lowAverageCount = $dashboardModel->getLowAverageCount($classIds);
        $overdueEvaluationCount = $dashboardModel->getOverdueEvaluationCount($classIds);
        $filteredClasses = $query === '' ? $classes : array_values(array_filter($classes, static function ($class) use ($query): bool {
            return mb_stripos(implode(' ', [(string) ($class['nom'] ?? ''), (string) ($class['niveau'] ?? ''), (string) ($class['matieres'] ?? '')]), $query) !== false;
        }));
        $sortKeys = ['classe' => 'nom', 'niveau' => 'niveau', 'effectif' => 'effectif', 'evaluations' => 'evaluations', 'moyenne' => 'moyenne'];
        $sortKey = $sortKeys[$sort];
        usort($filteredClasses, static function ($a, $b) use ($sortKey, $direction): int {
            $left = $a[$sortKey] ?? null; $right = $b[$sortKey] ?? null;
            $comparison = is_numeric($left) && is_numeric($right) ? (float) $left <=> (float) $right : strcasecmp((string) $left, (string) $right);
            return $direction === 'desc' ? -$comparison : $comparison;
        });

        $csrf = $this->csrf();
        $base = rtrim((string) $this->app->request()->base, '/');
        $content = $this->app->view()->fetch('dashboard/professeur', [
            'classes' => $classes,
            'filteredClasses' => $filteredClasses,
            'query' => $query,
            'sort' => $sort,
            'direction' => $direction,
            'lowAverageCount' => $lowAverageCount,
            'overdueEvaluationCount' => $overdueEvaluationCount,
            'base' => $base,
        ]);
        $this->app->render('layout', [
            'title' => 'Espace professeur',
            'page' => 'dashboard',
            'user' => $user,
            'csrf' => $csrf,
            'base' => $base,
            'content' => $content,
            'hideSearch' => true,
        ]);
    }

    /** @param array<string, mixed> $user */
    private function dashboardAdmin(array $user): void
    {
        $model = new DashboardModel($this->db);
        $classes = $model->getClasses();
        $requestedClass = $this->app->request()->query->classe ?? '';
        $classeId = null;
        foreach ($classes as $class) {
            if (is_string($requestedClass) && (string) $class['id'] === $requestedClass) {
                $classeId = (int) $class['id'];
                break;
            }
        }
        $perPage = 10;
        $query = $this->searchDashboardQuery();
        $sort = $this->dashboardSort(['eleve', 'matricule', 'classe', 'moyenne'], 'matricule');
        $direction = $this->dashboardDirection();
        $lowAverageCount = $model->getLowAverageCount();
        $overdueEvaluationCount = $model->getOverdueEvaluationCount();
        $totalNotes = $model->getTotalMoyennes($classeId, $query);
        $totalPages = max(1, (int) ceil($totalNotes / $perPage));
        $requestedPage = filter_var($this->app->request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) ? max(1, $requestedPage) : 1;
        $page = min($page, $totalPages);
        $notes = $model->getAllMoyennes($perPage, ($page - 1) * $perPage, $classeId, $query, $sort, $direction);

        $csrf = $this->csrf();

        $content = $this->app->view()->fetch('dashboard/admin', [
            'user'  => $user,
            'notes' => $notes,
            'totalNotes'  => $totalNotes,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'lowAverageCount' => $lowAverageCount,
            'overdueEvaluationCount' => $overdueEvaluationCount,
            'filterOptions' => ['classe' => $classes],
            'filters' => ['classe' => $classeId === null ? '' : (string) $classeId],
            'query' => $query,
            'sort' => $sort,
            'direction' => $direction,
            'csrf'  => $csrf,
            'base'  => rtrim($this->app->request()->base, '/'),
        ]);
        $this->app->render('layout', [
            'title'   => 'Tableau de bord',
            'page'    => 'dashboard',
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
            'base'    => rtrim((string) $this->app->request()->base, '/'),
        ]);
    }

    private function searchDashboardQuery(): string
    {
        $query = $this->app->request()->query->q ?? '';
        return is_string($query) ? trim(mb_substr($query, 0, 100)) : '';
    }

    /** @param array<int, string> $allowed */
    private function dashboardSort(array $allowed, string $default): string
    {
        $sort = $this->app->request()->query->tri ?? $default;
        return is_string($sort) && in_array($sort, $allowed, true) ? $sort : $default;
    }

    private function dashboardDirection(): string
    {
        return ($this->app->request()->query->ordre ?? '') === 'desc' ? 'desc' : 'asc';
    }
    /** @param array<string, mixed> $user */
    private function dashboardEleve(array $user): void
    {
        $eleveId = $this->policy->eleveIdOf($user);
        if ($eleveId === null) {
            $this->renderMissingStudentProfile($user, 'notes', 'Mes notes');
            return;
        }

        $allMoyennes = (new DashboardModel($this->db))->getMoyennesEleve($eleveId);
        $matiereOptions = [];
        foreach ($allMoyennes as $moyenne) {
            $matiere = (string) $moyenne['matiere'];
            $matiereOptions[$matiere] = $matiere;
        }
        $requestedMatiere = $this->app->request()->query->matiere ?? '';
        $selectedMatiere = is_string($requestedMatiere) && isset($matiereOptions[$requestedMatiere])
            ? $requestedMatiere
            : '';
        $moyennes = $selectedMatiere === ''
            ? $allMoyennes
            : array_values(array_filter($allMoyennes, static function ($moyenne) use ($selectedMatiere): bool {
                return (string) $moyenne['matiere'] === $selectedMatiere;
            }));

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
            'totalMoyennes' => count($allMoyennes),
            'filterOptions' => ['matiere' => array_values($matiereOptions)],
            'filters' => ['matiere' => $selectedMatiere],
            'base'     => rtrim((string) $this->app->request()->base, '/'),
        ]);

        $this->app->render('layout', [
            'title'   => 'Tableau de bord',
            'page'    => 'dashboard',
            'user'    => $user,
            'content' => $content,
            'csrf'    => $csrf,
            'base'    => rtrim((string) $this->app->request()->base, '/'),
        ]);
    }

    /** @param array<string, mixed> $user */
    private function renderMissingStudentProfile(array $user, string $page, string $title): void
    {
        $base = rtrim((string) $this->app->request()->base, '/');
        $content = '<section class="notice notice--error" role="alert">'
            . '<h2>Fiche élève introuvable</h2>'
            . "<p>Aucune fiche élève active n'est liée à ce compte. Contactez un administrateur pour vérifier le rattachement.</p>"
            . '<p>Vous pouvez vous déconnecter avec le bouton en haut de page.</p>'
            . '</section>';

        $this->app->render('layout', [
            'title' => $title,
            'page' => $page,
            'user' => $user,
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $base,
            'hideSearch' => true,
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

    /** @param array<int, \flight\util\Collection|array<string, mixed>> $notes
     *  @return array<string, array<int, string>>
     */
    private function noteFilterOptions(array $notes): array
    {
        $options = ['classe' => [], 'matiere' => [], 'evaluation' => [], 'statut' => []];
        foreach ($notes as $note) {
            $status = (int) ($note['absent'] ?? 0) === 1
                ? 'Absent'
                : (($note['note_id'] ?? null) === null || ($note['note_sur_20'] ?? null) === null ? 'Non noté' : 'Noté');
            foreach (['classe', 'matiere', 'evaluation'] as $key) {
                $value = (string) ($note[$key] ?? '');
                if ($value !== '') {
                    $options[$key][$value] = $value;
                }
            }
            $options['statut'][$status] = $status;
        }

        $options['classe'] = array_values($options['classe']);
        $options['matiere'] = array_values($options['matiere']);
        $options['evaluation'] = array_values($options['evaluation']);
        $options['statut'] = array_values($options['statut']);

        return $options;
    }

    /** @param array<string, array<int, string>> $options
     *  @return array<string, string>
     */
    private function selectedNoteFilters(array $options): array
    {
        $selected = [];
        foreach ($options as $key => $values) {
            $requested = $this->app->request()->query->{$key} ?? '';
            $selected[$key] = is_string($requested) && in_array($requested, $values, true) ? $requested : '';
        }

        return $selected;
    }

    /** @param array<int, \flight\util\Collection|array<string, mixed>> $notes
     *  @param array<string, string> $filters
     *  @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    private function filterNotes(array $notes, array $filters): array
    {
        return array_values(array_filter($notes, static function ($note) use ($filters): bool {
            $status = (int) ($note['absent'] ?? 0) === 1
                ? 'Absent'
                : (($note['note_id'] ?? null) === null || ($note['note_sur_20'] ?? null) === null ? 'Non noté' : 'Noté');

            return ($filters['classe'] === '' || (string) ($note['classe'] ?? '') === $filters['classe'])
                && ($filters['matiere'] === '' || (string) ($note['matiere'] ?? '') === $filters['matiere'])
                && ($filters['evaluation'] === '' || (string) ($note['evaluation'] ?? '') === $filters['evaluation'])
                && ($filters['statut'] === '' || $status === $filters['statut']);
        }));
    }
}
