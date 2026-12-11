<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\PreferenceModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class PreferenceController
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
        $user = $this->currentUser();
        $base = rtrim((string) $this->app->request()->base, '/');
        $content = $this->app->view()->fetch('preferences/index', [
            'language' => (new PreferenceModel($this->db))->languageForUser((int) $user['id']),
            'csrf' => $this->csrf(),
            'base' => $base,
            'notice' => $this->notice(),
        ]);
        $this->app->render('layout', [
            'title' => 'Préférences',
            'page' => 'preferences',
            'user' => $user,
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $base,
        ]);
    }

    public function update(): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) {
            $this->redirectNotice('error', 'Session expirée. Rechargez la page puis réessayez.');
            return;
        }

        $language = (string) ($data->language ?? '');
        if (!in_array($language, ['fr', 'en'], true)) {
            $this->redirectNotice('error', 'Langue non prise en charge.');
            return;
        }

        try {
            $user = $this->currentUser();
            (new PreferenceModel($this->db))->setLanguage((int) $user['id'], $language);
        } catch (\Throwable $error) {
            $this->redirectNotice('error', 'Impossible d’enregistrer la préférence. Réessayez.');
            return;
        }

        $this->redirectNotice('success', 'Préférences enregistrées.');
    }

    /** @return array{id: int, email: string, role: string, name: string} */
    private function currentUser(): array
    {
        $user = $this->session->get('user');
        $id = is_array($user) && isset($user['id']) ? filter_var($user['id'], FILTER_VALIDATE_INT) : false;
        if (!is_array($user) || !is_int($id) || $id < 1) {
            $this->app->redirect('/login');
            return ['id' => 0, 'email' => '', 'role' => '', 'name' => ''];
        }

        return [
            'id' => $id,
            'email' => is_string($user['email'] ?? null) ? $user['email'] : '',
            'role' => is_string($user['role'] ?? null) ? $user['role'] : '',
            'name' => is_string($user['name'] ?? null) ? $user['name'] : '',
        ];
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

    private function validCsrf(string $token): bool
    {
        $stored = $this->session->get('csrf');
        return is_string($stored) && hash_equals($stored, $token);
    }

    /** @return array{type: string, message: string}|null */
    private function notice(): ?array
    {
        $query = $this->app->request()->query;
        foreach (['success', 'error'] as $type) {
            $message = $query->{$type} ?? null;
            if (is_string($message) && $message !== '') {
                return ['type' => $type, 'message' => $message];
            }
        }
        return null;
    }

    private function redirectNotice(string $type, string $message): void
    {
        $this->app->redirect(
            rtrim((string) $this->app->request()->base, '/') . '/preferences?'
            . http_build_query([$type => $message])
        );
    }
}
