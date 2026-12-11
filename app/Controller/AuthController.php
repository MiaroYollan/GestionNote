<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use App\Utils\Config;
use App\Utils\EmailVerificationMailer;

final class AuthController
{
    private const MAX_TENTATIVES = 5;
    private const RESET_REQUEST_WINDOW_SECONDS = 900;
    private const MAX_RESET_REQUESTS_PER_WINDOW = 3;
    private const RESET_TOKEN_TTL_SECONDS = 60;
    private const EMAIL_VERIFICATION_TTL_SECONDS = 86400;

    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private Session $session,
        private Config $config,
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
            'success' => is_string($flash['success'] ?? null) ? $flash['success'] : null,
            'old' => ['email' => is_string($flash['email'] ?? null) ? $flash['email'] : ''],
        ]);
    }

    public function showPasswordResetRequest(): void
    {
        $this->preventAuthPageCaching();
        if (is_array($this->session->get('user'))) {
            $this->app->redirect('/dashboard');
            return;
        }

        $flash = $this->consumeFlash('auth_reset_request_flash');
        $this->app->render('auth/passwordResetRequest', [
            'csrf' => $this->csrf(),
            'error' => is_string($flash['error'] ?? null) ? $flash['error'] : null,
            'message' => is_string($flash['message'] ?? null) ? $flash['message'] : null,
            'resetLink' => is_string($flash['resetLink'] ?? null) ? $flash['resetLink'] : null,
            'old' => ['email' => is_string($flash['email'] ?? null) ? $flash['email'] : ''],
        ]);
    }

    public function submitPasswordResetRequest(): void
    {
        $this->preventAuthPageCaching();
        $data = $this->app->request()->data;
        $email = strtolower(trim((string) ($data->email ?? '')));

        if (!$this->checkCsrf((string) ($data->csrf ?? ''))) {
            $this->session->set('auth_reset_request_flash', [
                'error' => 'Session expirée, veuillez réessayer.',
                'email' => $email,
            ]);
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set('auth_reset_request_flash', [
                'error' => 'Adresse e-mail invalide.',
                'email' => $email,
            ]);
        } else {
            $resetLink = null;
            $message = $this->config->env() === 'development'
                ? 'Si cette adresse est associée à un compte, utilisez le lien de démonstration ci-dessous.'
                : 'Le service d’envoi des e-mails n’est pas configuré.';
            $now = time();
            $lastRequest = $this->session->get('auth_reset_last_request_at');
            $sessionLimited = is_int($lastRequest) && $lastRequest > $now - self::RESET_REQUEST_WINDOW_SECONDS;
            $this->session->set('auth_reset_last_request_at', $now);

            if (!$sessionLimited && $this->config->env() === 'development') {
                $user = $this->db->fetchRow(
                    'SELECT id FROM utilisateurs WHERE email = ? AND actif = 1 AND supprime_le IS NULL',
                    [$email]
                );

                if ($user !== null) {
                    $recentRequests = $this->db->fetchRow(
                        'SELECT COUNT(*) AS total FROM jetons_reinitialisation
                         WHERE utilisateur_id = ? AND cree_le >= ?',
                        [(int) $user['id'], gmdate('Y-m-d H:i:s', $now - self::RESET_REQUEST_WINDOW_SECONDS)]
                    );

                    if ((int) ($recentRequests['total'] ?? 0) < self::MAX_RESET_REQUESTS_PER_WINDOW) {
                        $token = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        try {
                            $this->db->beginTransaction();
                            $this->db->runQuery(
                                'UPDATE jetons_reinitialisation SET utilise = 1
                                 WHERE utilisateur_id = ? AND utilise = 0',
                                [(int) $user['id']]
                            );
                            $this->db->runQuery(
                                'INSERT INTO jetons_reinitialisation (utilisateur_id, jeton_hash, expire_le)
                                 VALUES (?, ?, ?)',
                                [(int) $user['id'], $tokenHash, gmdate('Y-m-d H:i:s', $now + self::RESET_TOKEN_TTL_SECONDS)]
                            );
                            $this->db->commit();
                            $resetLink = $this->config->baseUrl() . 'reinitialiser-mot-de-passe/' . $token;
                        } catch (\Throwable $exception) {
                            if ($this->db->inTransaction()) {
                                $this->db->rollBack();
                            }
                            $message = 'Impossible de créer le lien de démonstration. Réessayez plus tard.';
                        }
                    }
                }
            }

            $this->session->set('auth_reset_request_flash', [
                'message' => $message,
                'email' => $email,
                'resetLink' => $resetLink,
            ]);
        }

        $this->app->redirect('/mot-de-passe-oublie');
    }

    /** @param string|int $token */
    public function showPasswordReset($token): void
    {
        $this->preventAuthPageCaching();
        $token = (string) $token;
        $flash = $this->consumeFlash('auth_password_reset_flash');
        $validToken = $this->findUsableResetToken($token) !== null;

        $this->app->render('auth/passwordReset', [
            'csrf' => $this->csrf(),
            'token' => $token,
            'validToken' => $validToken,
            'error' => is_string($flash['error'] ?? null)
                ? $flash['error']
                : ($validToken ? null : 'Ce lien est invalide, expiré ou a déjà été utilisé.'),
        ]);
    }

    public function resetPassword(): void
    {
        $this->preventAuthPageCaching();
        $data = $this->app->request()->data;
        $token = (string) ($data->token ?? '');
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirm ?? '');

        if (!$this->checkCsrf((string) ($data->csrf ?? ''))) {
            $this->session->set('auth_password_reset_flash', ['error' => 'Session expirée, veuillez réessayer.']);
            $this->app->redirect($this->resetRedirect($token));
            return;
        }
        if (strlen($password) < 8) {
            $this->session->set('auth_password_reset_flash', ['error' => 'Le mot de passe doit contenir au moins 8 caractères.']);
            $this->app->redirect($this->resetRedirect($token));
            return;
        }
        if ($password !== $confirmation) {
            $this->session->set('auth_password_reset_flash', ['error' => 'Les mots de passe ne correspondent pas.']);
            $this->app->redirect($this->resetRedirect($token));
            return;
        }

        $tokenRow = $this->findUsableResetToken($token);
        if ($tokenRow === null) {
            $this->session->set('auth_password_reset_flash', ['error' => 'Ce lien est invalide, expiré ou a déjà été utilisé.']);
            $this->app->redirect($this->resetRedirect($token));
            return;
        }

        try {
            $this->db->beginTransaction();
            $claimed = $this->db->runQuery(
                'UPDATE jetons_reinitialisation SET utilise = 1
                 WHERE id = ? AND utilise = 0 AND expire_le > ?',
                [(int) $tokenRow['id'], gmdate('Y-m-d H:i:s')]
            );
            if ($claimed->rowCount() !== 1) {
                $this->db->rollBack();
                $this->session->set('auth_password_reset_flash', ['error' => 'Ce lien est invalide, expiré ou a déjà été utilisé.']);
                $this->app->redirect($this->resetRedirect($token));
                return;
            }

            $updated = $this->db->runQuery(
                'UPDATE utilisateurs SET mot_de_passe_hash = ?, modifie_le = ? WHERE id = ? AND supprime_le IS NULL',
                [password_hash($password, PASSWORD_DEFAULT), gmdate('Y-m-d H:i:s'), (int) $tokenRow['utilisateur_id']]
            );
            if ($updated->rowCount() !== 1) {
                throw new \RuntimeException('The password reset account no longer exists.');
            }
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->session->set('auth_password_reset_flash', ['error' => 'Une erreur est survenue, veuillez réessayer.']);
            $this->app->redirect($this->resetRedirect($token));
            return;
        }

        $this->app->redirect('/login');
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
            (new AuditLogModel($db))->record('LOGIN_FAILED', null, (int) $user['id'], 'utilisateur', (int) $user['id']);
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
            (new AuditLogModel($db))->record(
                'LOGIN_FAILED',
                null,
                $user ? (int) $user['id'] : null,
                $user ? 'utilisateur' : null,
                $user ? (int) $user['id'] : null
            );
            $this->loginError('E-mail ou mot de passe incorrect.', $email);
            return;
        }

        if (($user['role'] ?? '') === 'eleve' && (int) ($user['email_verifie'] ?? 0) !== 1) {
            $db->runQuery(
                'UPDATE utilisateurs SET tentatives_echouees = 0, verrouille_jusqua = NULL WHERE id = ?',
                [$user['id']]
            );
            $this->loginError('Adresse e-mail non vérifiée. Consultez votre boîte de réception ou contactez l’administrateur.', $email);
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

                $token = bin2hex(random_bytes(32));
                $db->runQuery(
                    'INSERT INTO jetons_verification_email (utilisateur_id, email_a_verifier, jeton_hash, expire_le)
                     VALUES (?, ?, ?, ?)',
                    [$userId, $old['email'], hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + self::EMAIL_VERIFICATION_TTL_SECONDS)]
                );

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

        $mailSent = isset($token) && (new EmailVerificationMailer($this->config))->send($old['email'], $token);
        $this->session->set('auth_login_flash', $mailSent
            ? ['success' => 'Compte créé. Consultez votre boîte e-mail pour vérifier votre adresse avant de vous connecter.']
            : ['error' => 'Compte créé, mais l’e-mail de vérification n’a pas pu être envoyé. Vérifiez la configuration de messagerie ou contactez l’administrateur.']);
        $this->app->redirect('/login');
    }

    public function verifyEmail(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            $this->session->set('auth_login_flash', ['error' => 'Lien de vérification invalide ou expiré.']);
            $this->app->redirect('/login');
            return;
        }

        $tokenRow = $this->db->fetchRow(
            'SELECT t.id, t.utilisateur_id, t.email_a_verifier
             FROM jetons_verification_email t
             JOIN utilisateurs u ON u.id = t.utilisateur_id
             WHERE t.jeton_hash = ? AND t.expire_le > ? AND u.actif = 1 AND u.supprime_le IS NULL',
            [hash('sha256', $token), gmdate('Y-m-d H:i:s')]
        );
        if ($tokenRow === null) {
            $this->session->set('auth_login_flash', ['error' => 'Lien de vérification invalide ou expiré.']);
            $this->app->redirect('/login');
            return;
        }

        try {
            $this->db->beginTransaction();
            $claimed = $this->db->runQuery(
                'DELETE FROM jetons_verification_email WHERE id = ? AND expire_le > ?',
                [(int) $tokenRow['id'], gmdate('Y-m-d H:i:s')]
            );
            if ($claimed->rowCount() !== 1) {
                $this->db->rollBack();
                $this->session->set('auth_login_flash', ['error' => 'Lien de vérification invalide ou expiré.']);
                $this->app->redirect('/login');
                return;
            }

            $this->db->runQuery(
                'UPDATE utilisateurs SET email = ?, email_verifie = 1, email_verifie_le = ?, modifie_le = ?
                 WHERE id = ? AND supprime_le IS NULL',
                [(string) $tokenRow['email_a_verifier'], gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s'), (int) $tokenRow['utilisateur_id']]
            );
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->session->set('auth_login_flash', ['error' => 'Impossible de vérifier cette adresse e-mail. Contactez l’administrateur.']);
            $this->app->redirect('/login');
            return;
        }

        $this->session->set('auth_login_flash', ['success' => 'Adresse e-mail vérifiée. Vous pouvez maintenant vous connecter.']);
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

    private function findUsableResetToken(string $token): ?Collection
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        return $this->db->fetchRow(
            'SELECT t.id, t.utilisateur_id FROM jetons_reinitialisation t
             JOIN utilisateurs u ON u.id = t.utilisateur_id
             WHERE t.jeton_hash = ? AND t.utilise = 0 AND t.expire_le > ?
               AND u.actif = 1 AND u.supprime_le IS NULL',
            [hash('sha256', $token), gmdate('Y-m-d H:i:s')]
        );
    }

    private function resetRedirect(string $token): string
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1
            ? '/reinitialiser-mot-de-passe/' . $token
            : '/mot-de-passe-oublie';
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
