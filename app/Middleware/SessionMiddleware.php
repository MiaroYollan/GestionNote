<?php
declare(strict_types=1);

namespace App\Middleware;

final class SessionMiddleware
{
    public function before(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        // Dossier de sessions propre au projet (racine/storage/sessions)
        $dir = dirname(__DIR__, 2) . '/storage/sessions';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        session_save_path($dir);

        session_name('notes_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}