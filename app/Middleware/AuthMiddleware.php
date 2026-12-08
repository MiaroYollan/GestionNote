<?php
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

final class AuthMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /** @param array<string, mixed> $params */
    public function before(array $params): void
    {
        $this->app->response()->header([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);

        if (!is_array($this->session->get('user'))) {
            $this->app->redirect('/login');
            exit;
        }
    }
}
