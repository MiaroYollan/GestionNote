<?php

declare(strict_types=1);

namespace App\Controller;

use Flight;

final class AuthController
{
    private const MAX_TENTATIVES = 5;

    // ---------- Connexion ----------
    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            Flight::redirect('/');
            return;
        }
        Flight::render('auth/login', ['csrf' => $this->csrf(), 'error' => null, 'old' => ['email' => '']]);
    }

    public function login(): void
    {
        $data  = Flight::request()->data;
        $email = strtolower(trim((string) ($data->email ?? '')));
        $pass  = (string) ($data->password ?? '');

        if (!$this->checkCsrf((string) ($data->csrf ?? ''))) {
            $this->loginError('Session expirée, veuillez réessayer.', $email);
            return;
        }

        $db   = Flight::db();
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

        session_regenerate_id(true);   // évite la fixation de session
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],  // lu en base, jamais envoyé par le client
        ];

        Flight::redirect('/');
    }

    // ---------- Inscription ----------
    public function showRegister(): void
    {
        Flight::render('auth/register', [
            'csrf' => $this->csrf(),
            'errors' => [],
            'old'  => ['nom' => '', 'prenom' => '', 'email' => ''],
        ]);
    }

    public function register(): void
    {
        $data   = Flight::request()->data;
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
            $db = Flight::db();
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
                $errors[] = str_contains($e->getMessage(), 'UNIQUE')
                    ? 'Impossible de créer ce compte avec cette adresse.'
                    : 'Une erreur est survenue, veuillez réessayer.';
            }
        }

        if ($errors) {
            Flight::render('auth/register', ['csrf' => $this->csrf(), 'errors' => $errors, 'old' => $old]);
            return;
        }

        Flight::redirect('/login');
    }

    // ---------- Déconnexion ----------
    public function logout(): void
    {
        if ($this->checkCsrf((string) (Flight::request()->data->csrf ?? ''))) {
            $_SESSION = [];
            session_destroy();
        }
        Flight::redirect('/login');
    }

    // ---------- Outils privés ----------
    private function loginError(string $msg, string $email): void
    {
        Flight::render('auth/login', ['csrf' => $this->csrf(), 'error' => $msg, 'old' => ['email' => $email]]);
    }

    private function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    private function checkCsrf(string $token): bool
    {
        return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
