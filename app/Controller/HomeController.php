<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    public function __construct(
        private Engine $app,
        private Session $session,
    ) {
    }
    public function index(): void
    {
        if (!is_array($this->session->get('user'))) {
            $this->app->redirect('/login');
            return;
        }

        $this->app->redirect('/dashboard');
    }
}
