<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class AuthController
{
    private const MAX_TENTATIVES = 5;

    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private Session $session,
    ) {
    }
    // ---------- Connexion ----------
    public function showLogin(): void
    {
        $this->preventAuthPageCaching();
        if (is_array($this->session->get('user'))) {
            $this->app->redirect('/dashboard');
            return;
        }

        $flash = $this->consumeFlash('auth_login_flash');
        $this->app->render('auth/login', [
            'csrf' => $this->csrf(),
            'error' => is_string($flash['error'] ?? null) ? $flash['error'] : null,
            'old' => ['email' => is_string($flash['email'] ?? null) ? $flash['email'] : ''],
        ]);
    }

    public function login(): void
    {
        $this->preventAuthPageCaching();
        if (is_array($this->session->get('user'))) {
            $this->app->redirect('/dashboard');
            return;
        }

        $data  = $this->app->request()->data;
        $email = strtolower(trim((string) ($data->email ?? '')));
        $pass  = (string) ($data->password ?? '');

        if (!$this->checkCsrf((string) ($data->csrf ?? ''))) {
            $this->loginError('Session expirée, veuillez réessayer.', $email);
            return;
        }

        $db   = $this->db;
        $user = $db->fetchRow(
            'SELECT u.*, r.nom AS role FROM utilisateurs u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? AND u.supprime_le IS NULL',
            [$email]
        );

        // Compte verrouillé ?
        if ($user && $user['verrouille_jusqua'] && $user['verrouille_jusqua'] > gmdate('Y-m-d H:i:s')) {
            $this->loginError('Trop de tentatives. Réessayez dans quelques minutes.', $email);
            return;
        }

        // Message volontairement identique que l'e-mail existe ou non
        if (!$user || !$user['actif'] || !password_verify($pass, $user['mot_de_passe_hash'])) {
            if ($user) {
                $db->runQuery(
                    "UPDATE utilisateurs
                     SET tentatives_echouees = tentatives_echouees + 1,
                         verrouille_jusqua = CASE WHEN tentatives_echouees + 1 >= ?
                                             THEN datetime('now', '+15 minutes')
                                             ELSE verrouille_jusqua END
                     WHERE id = ?",
                    [self::MAX_TENTATIVES, $user['id']]
                );
            }
            $this->loginError('E-mail ou mot de passe incorrect.', $email);
            return;
        }

        // Succès
        $db->runQuery(
            "UPDATE utilisateurs
             SET tentatives_echouees = 0, verrouille_jusqua = NULL, derniere_connexion = datetime('now')
             WHERE id = ?",
            [$user['id']]
        );

        $this->session->regenerate(true);
        $this->session->set('user', [
            'id'    => (int) $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],  // lu en base, jamais envoyé par le client
            'name'  => $this->displayName((int) $user['id'], (string) $user['email']),
        ]);

        $this->app->redirect('/dashboard');
    }

    // ---------- Inscription ----------
    public function showRegister(): void
    {
        $this->preventAuthPageCaching();
        if (is_array($this->session->get('user'))) {
            $this->app->redirect('/dashboard');
            return;
        }

        $flash = $this->consumeFlash('auth_register_flash');

        $this->app->render('auth/register', [
            'csrf' => $this->csrf(),
            'errors' => is_array($flash['errors'] ?? null) ? $flash['errors'] : [],
            'old'  => is_array($flash['old'] ?? null)
                ? $flash['old']
                : ['nom' => '', 'prenom' => '', 'email' => ''],
        ]);
    }

    public function register(): void
    {
        $this->preventAuthPageCaching();
        if (is_array($this->session->get('user'))) {
            $this->app->redirect('/dashboard');
            return;
        }

        $data   = $this->app->request()->data;
        $old    = [
            'nom'    => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'email'  => strtolower(trim((string) ($data->email ?? ''))),
        ];
        $pass    = (string) ($data->password ?? '');
        $confirm = (string) ($data->password_confirm ?? '');
        $errors  = [];

        if (!$this->checkCsrf((string) ($data->csrf ?? ''))) $errors[] = 'Session expirée, veuillez réessayer.';
        if ($old['nom'] === '' || $old['prenom'] === '')      $errors[] = 'Le nom et le prénom sont obligatoires.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse e-mail invalide.';
        if (strlen($pass) < 8)                                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        if ($pass !== $confirm)                               $errors[] = 'Les mots de passe ne correspondent pas.';

        if (!$errors) {
            $db = $this->db;
            try {
                $db->beginTransaction();

                // Le rôle est imposé par le serveur : toujours 'eleve'
                $db->runQuery(
                    'INSERT INTO utilisateurs (email, mot_de_passe_hash, role_id)
                     VALUES (?, ?, (SELECT id FROM roles WHERE nom = ?))',
                    [$old['email'], password_hash($pass, PASSWORD_DEFAULT), 'eleve']
                );
                $userId = (int) $db->lastInsertId();

                $db->runQuery(
                    'INSERT INTO eleves (utilisateur_id, matricule, nom, prenom) VALUES (?, ?, ?, ?)',
                    [$userId, 'TMP' . $userId, mb_strtoupper($old['nom']), $old['prenom']]
                );
                $eleveId = (int) $db->lastInsertId();
                $db->runQuery('UPDATE eleves SET matricule = ? WHERE id = ?', [sprintf('ETU%04d', $eleveId), $eleveId]);

                $db->commit();
            } catch (\PDOException $e) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = strpos($e->getMessage(), 'UNIQUE') !== false
                    ? 'Impossible de créer ce compte avec cette adresse.'
                    : 'Une erreur est survenue, veuillez réessayer.';
            }
        }

        if ($errors) {
            $this->session->set('auth_register_flash', ['errors' => $errors, 'old' => $old]);
            $this->app->redirect('/register');
            return;
        }

        $this->app->redirect('/login');
    }

    // ---------- Déconnexion ----------
    public function logout(): void
    {
        if (!$this->checkCsrf((string) ($this->app->request()->data->csrf ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide.');
            return;
        }

        $this->session->clear();
        $this->session->regenerate(true);
        $this->session->commit();
        $this->app->redirect('/login');
    }

    // ---------- Outils privés ----------
    private function loginError(string $msg, string $email): void
    {
        $this->preventAuthPageCaching();
        $this->session->set('auth_login_flash', ['error' => $msg, 'email' => $email]);
        $this->app->redirect('/login');
    }

    /** @return array<string, mixed> */
    private function consumeFlash(string $key): array
    {
        $flash = $this->session->get($key);
        $this->session->delete($key);

        return is_array($flash) ? $flash : [];
    }

    private function preventAuthPageCaching(): void
    {
        $this->app->response()->header([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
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

    private function checkCsrf(string $token): bool
    {
        $storedToken = $this->session->get('csrf');
        return is_string($storedToken) && hash_equals($storedToken, $token);
    }

    private function displayName(int $userId, string $email): string
    {
        $profile = $this->db->fetchRow(
            'SELECT prenom, nom FROM eleves WHERE utilisateur_id = ? AND supprime_le IS NULL',
            [$userId]
        );

        if ($profile === null) {
            $profile = $this->db->fetchRow(
                'SELECT prenom, nom FROM professeurs WHERE utilisateur_id = ? AND supprime_le IS NULL',
                [$userId]
            );
        }

        if ($profile !== null) {
            $name = trim((string) $profile['prenom'] . ' ' . (string) $profile['nom']);
            if ($name !== '') {
                return $name;
            }
        }

        return $email;
    }
}
