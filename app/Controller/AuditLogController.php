<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class AuditLogController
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
        $model = new AuditLogModel($this->db);
        $query = $this->app->request()->query;
        $actions = $model->getActions();
        $users = $model->getUsers();
        $error = null;

        $actionValue = $query->action ?? null;
        $action = null;
        if ($actionValue !== null && $actionValue !== '') {
            if (!is_string($actionValue) || !in_array($actionValue, $actions, true)) {
                $error = 'Le filtre d’action est invalide.';
            } else {
                $action = $actionValue;
            }
        }

        $userValue = $query->user_id ?? null;
        $userId = null;
        if ($userValue !== null && $userValue !== '') {
            $validatedUserId = is_scalar($userValue)
                ? filter_var((string) $userValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if (!is_int($validatedUserId)) {
                $error = 'Le filtre utilisateur est invalide.';
            } else {
                $userId = $validatedUserId;
            }
        }

        $from = $this->readDate($query->from ?? null, 'date de début', $error);
        $to = $this->readDate($query->to ?? null, 'date de fin', $error);
        if ($from !== null && $to !== null && $from > $to) {
            $error = 'La date de début doit précéder ou égaler la date de fin.';
            $from = null;
            $to = null;
        }

        $filters = ['action' => $action, 'user_id' => $userId, 'from' => $from, 'to' => $to];
        $perPage = 25;
        $total = $model->countFiltered($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $pageValue = $query->page ?? 1;
        $requestedPage = is_scalar($pageValue)
            ? filter_var((string) $pageValue, FILTER_VALIDATE_INT)
            : false;
        $page = min($pages, is_int($requestedPage) ? max(1, $requestedPage) : 1);
        $entries = $model->getPage($filters, $perPage, ($page - 1) * $perPage);

        $base = rtrim((string) $this->app->request()->base, '/');
        $content = $this->app->view()->fetch('admin/journal', [
            'entries' => $entries,
            'actions' => $actions,
            'users' => $users,
            'filters' => $filters,
            'error' => $error,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'base' => $base,
        ]);
        $user = $this->session->get('user');
        $this->app->render('layout', [
            'title' => 'Journal des actions',
            'page' => 'journal',
            'user' => is_array($user) ? $user : [],
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $base,
        ]);
    }

    private function readDate($value, string $label, ?string &$error): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            $error = 'La ' . $label . ' est invalide.';
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $error = 'La ' . $label . ' est invalide.';
            return null;
        }

        return $value;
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
