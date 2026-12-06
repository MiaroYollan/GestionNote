<?php
declare(strict_types=1);

namespace App\Middleware;

use Flight;

final class AuthMiddleware
{
    public function before(): void
    {
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/login');
            exit;
        }
    }
}