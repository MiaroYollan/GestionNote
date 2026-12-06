<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\Engine;
USE flight\Session;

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
        $csrf = $this->session->get('csrf');
        if (!is_string($csrf)) {
            $csrf = bin2hex(random_bytes(32));
            $this->session->set('csrf', $csrf);
        }

        $this->app->render('dashboard', [
            'user' => $this->session->get('user'),
            'csrf' => $csrf,
        ]);
    }
}
