<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClasseModel;
use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Espace professeur : ses classes, puis les élèves d'une classe.
 * Un admin voit toutes les classes et toutes les matières.
 */
final class ClasseController
{
    private const PER_PAGE = 20;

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
        $user = $this->staffUser();
        if ($user === null) {
            return;
        }

        $this->renderPage('classe/index', [
            'classes' => $this->classCards($user),
        ], $user, 'Mes classes');
    }

    public function show(string $id): void
    {
        $user = $this->staffUser();
        if ($user === null) {
            return;
        }

        $classeId = $this->positiveInt($id);
        if ($classeId === null || !$this->policy->canViewClasse($user, $classeId)) {
            $this->app->halt(403, 'Vous ne pouvez pas consulter cette classe.');
            return;
        }

        $model = new ClasseModel($this->db);
        $classe = $model->header($classeId);
        if ($classe === null) {
            $this->app->halt(404, 'Classe introuvable.');
            return;
        }

        $enseignements = $model->enseignements($classeId, $this->profIdFilter($user));
        $periodes = $model->periodes($classeId);
        $query = $this->app->request()->query;

        // Chaque filtre est validé contre une liste blanche : une valeur inconnue est ignorée.
        $enseignementId = $this->allowedId($query->matiere ?? null, $enseignements);
        $periodeId = $this->allowedId($query->periode ?? null, $periodes);
        $filters = [
            'q' => mb_substr($this->text($query->q ?? ''), 0, 100),
            'sexe' => $this->oneOf($query->sexe ?? '', ['M', 'F']),
            'statut' => $this->oneOf($query->statut ?? '', ['inscrit', 'redoublant']),
            'resultat' => $this->oneOf($query->resultat ?? '', ClasseModel::RESULTS),
            'tri' => $this->oneOf($query->tri ?? '', ClasseModel::SORTS),
            'periode' => $periodeId,
        ];
        if ($filters['tri'] === '') {
            $filters['tri'] = 'nom';
        }

        $ids = $enseignementId !== null ? [$enseignementId] : array_map(
            static function (array $row): int {
                return (int) $row['id'];
            },
            $enseignements
        );

        $requestedPage = $this->positiveInt($query->page ?? '1') ?? 1;
        $result = $model->students($classeId, $ids, $filters, $requestedPage, self::PER_PAGE);
        $totalPages = max(1, (int) ceil($result['total'] / self::PER_PAGE));
        if ($requestedPage > $totalPages) {
            $requestedPage = $totalPages;
            $result = $model->students($classeId, $ids, $filters, $requestedPage, self::PER_PAGE);
        }

        $this->renderPage('classe/show', [
            'classe' => $classe,
            'enseignements' => $enseignements,
            'periodes' => $periodes,
            'stats' => $model->stats($classeId, $ids, $periodeId),
            'students' => $result['rows'],
            'total' => $result['total'],
            'page' => $requestedPage,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'matiere' => $enseignementId,
        ], $user, (string) $classe['nom']);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>>
     */
    private function classCards(array $user): array
    {
        $ids = array_map(static function ($class): int {
            return (int) $class['id'];
        }, $this->policy->classesFor($user));

        return (new ClasseModel($this->db))->summaries($ids, $this->profIdFilter($user));
    }

    /**
     * @param array<string, mixed> $user
     * Admin : null (toutes les matières). Professeur : son identifiant (0 si aucune fiche).
     */
    private function profIdFilter(array $user): ?int
    {
        if (($user['role'] ?? null) === 'admin') {
            return null;
        }

        return $this->policy->professeurIdOf($user) ?? 0;
    }

    /** @return array<string, mixed>|null */
    private function staffUser(): ?array
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect($this->basePath() . '/login');
            return null;
        }

        if (!in_array($user['role'] ?? null, ['professeur', 'admin'], true)) {
            $this->app->halt(403, 'Accès réservé au personnel.');
            return null;
        }

        return $user;
    }

    /**
     * @param mixed $value
     * @param array<int, array<string, mixed>> $allowed
     */
    private function allowedId($value, array $allowed): ?int
    {
        $id = $this->positiveInt($value);
        if ($id === null) {
            return null;
        }

        foreach ($allowed as $row) {
            if ((int) $row['id'] === $id) {
                return $id;
            }
        }

        return null;
    }

    /**
     * @param mixed $value
     * @param array<int, string> $allowed
     */
    private function oneOf($value, array $allowed): string
    {
        $value = $this->text($value);
        return in_array($value, $allowed, true) ? $value : '';
    }

    /** @param mixed $value */
    private function positiveInt($value): ?int
    {
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        return is_int($id) && $id > 0 ? $id : null;
    }

    /** @param mixed $value */
    private function text($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $user
     */
    private function renderPage(string $template, array $data, array $user, string $title): void
    {
        $csrf = $this->csrfToken();
        $base = $this->basePath();
        $content = $this->app->view()->fetch($template, $data + ['base' => $base]);
        $this->app->render('layout', [
            'title' => $title,
            'page' => 'classes',
            'user' => $user,
            'csrf' => $csrf,
            'base' => $base,
            'content' => $content,
            'hideSearch' => true,
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }

    private function basePath(): string
    {
        return rtrim((string) $this->app->request()->base, '/');
    }
}
