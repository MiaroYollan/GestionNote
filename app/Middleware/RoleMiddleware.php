<?php 
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

abstract class RoleMiddleware
{
    protected Engine $app;
    protected Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    abstract protected function roles(): array;

    /** @param array<string, mixed> $params */
    public function before(array $params): void
    {
        $user = $this->session->get('user');

        if (!is_array($user)) {
            $this->app->redirect('/login');
            exit;
        }

        if (!in_array($user['role'] ?? '', $this->roles(), true)) {
            $this->app->redirect('/acces-refuse', 403);
            exit;
            return;
        }
    }
}
