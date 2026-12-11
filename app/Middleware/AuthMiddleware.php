<?php
declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;

final class AuthMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Session */
    private $session;

    private ?SimplePdo $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Session $session, ?SimplePdo $db = null)
    {
        $this->app = $app;
        $this->session = $session;
        $this->db = $db;
    }

    /** @param array<string, mixed> $params */
    public function before(array $params): void
    {
        $this->app->response()->header([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);

        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect('/login');
            exit;
        }

        if (($user['role'] ?? '') === 'eleve') {
            $account = $this->db !== null && isset($user['id'])
                ? $this->db->fetchRow(
                    'SELECT email_verifie FROM utilisateurs WHERE id = ? AND supprime_le IS NULL',
                    [(int) $user['id']]
                )
                : null;

            if ($account === null || (int) $account['email_verifie'] !== 1) {
                $this->session->delete('user');
                $this->session->set('auth_login_flash', [
                    'error' => 'Adresse e-mail non vérifiée. Consultez votre boîte de réception ou contactez l’administrateur.',
                ]);
                $this->app->redirect('/login');
                exit;
            }
        }
    }
}
