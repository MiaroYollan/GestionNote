<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

final class ErrorController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function forbidden(): void
    {
        $this->app->response()->status(403);
        $this->app->render('errors/forbidden', ['title' => 'Accès refusé']);
    }
}
