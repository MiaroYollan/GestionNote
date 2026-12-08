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
        $allNotes = $model->getDetailsForEleve($eleveId);
        $filterOptions = $this->filterOptions($allNotes);
        $filters = $this->selectedFilters($filterOptions);
        $notes = $this->filterNotes($allNotes, $filters);
        $query = $this->searchQuery();
        $notes = $this->searchNotes($notes, $query);
        $sort = $this->sortKey();
        $notes = $this->sortNotes($notes, $sort);

        $csrf = $this->csrf();
        $base = rtrim($this->app->request()->base, '/');
        $content = $this->app->view()->fetch('admin/noteEleve', [
            'notes' => $notes,
            'totalNotes' => count($allNotes),
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'query' => $query,
            'sort' => $sort,
            'base'  => $base,
            'eleveId' => $eleveId,
            'eleveName' => $allNotes === [] ? ($model->getEleveName($eleveId) ?? 'l’élève') : (string) $allNotes[0]['eleve'],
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

    private function searchQuery(): string
    {
        $query = $this->app->request()->query->q ?? '';
        return is_string($query) ? trim(mb_substr($query, 0, 100)) : '';
    }

    private function sortKey(): string
    {
        $sort = $this->app->request()->query->tri ?? '';
        $allowed = ['classe', 'matiere', 'evaluation', 'date', 'note', 'coefficient'];
        return is_string($sort) && in_array($sort, $allowed, true) ? $sort : 'date';
    }

    private function searchNotes(array $notes, string $query): array
    {
        if ($query === '') return $notes;
        $needle = mb_strtolower($query);
        return array_values(array_filter($notes, static function ($note) use ($needle): bool {
            $haystack = mb_strtolower(implode(' ', [(string) ($note['classe'] ?? ''), (string) ($note['matiere'] ?? ''), (string) ($note['evaluation'] ?? '')]));
            return mb_strpos($haystack, $needle) !== false;
        }));
    }

    private function sortNotes(array $notes, string $sort): array
    {
        $keys = ['classe' => 'classe', 'matiere' => 'matiere', 'evaluation' => 'evaluation', 'date' => 'date_evaluation', 'note' => 'note_sur_20', 'coefficient' => 'coef_matiere'];
        $key = $keys[$sort];
        usort($notes, static function ($a, $b) use ($key, $sort): int {
            $left = $a[$key] ?? null;
            $right = $b[$key] ?? null;
            $cmp = is_numeric($left) && is_numeric($right) ? (float) $left <=> (float) $right : strcasecmp((string) $left, (string) $right);
            return in_array($sort, ['note', 'date'], true) ? -$cmp : $cmp;
        });
        return $notes;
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
    private function filterOptions(array $notes): array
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
    private function selectedFilters(array $options): array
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
