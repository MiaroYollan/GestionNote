<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AdminModel;
use App\Model\EleveModel;
use App\Utils\Config;
use App\Utils\EmailVerificationMailer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class AdminEleveController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private EmailVerificationMailer $verificationMailer;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Config $config = null)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->verificationMailer = new EmailVerificationMailer($config ?? new Config([]));
    }

    public function index(): void
    {
        $model = new EleveModel($this->db);
        $perPage = 10;
        $verification = $this->verificationFilter((string) ($this->app->request()->query->verification ?? 'all'));
        $total = $model->getAdminCount($verification);
        $pages = max(1, (int) ceil($total / $perPage));
        $requested = filter_var($this->app->request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = min($pages, is_int($requested) ? max(1, $requested) : 1);
        $this->render('admin/eleves', [
            'eleves' => $model->getAdminPage($perPage, ($page - 1) * $perPage, $verification),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'verification' => $verification,
            'base' => $this->base(),
            'notice' => $this->notice(),
        ], 'Élèves');
    }

    public function detail(string $id): void
    {
        $eleve = (new EleveModel($this->db))->getAdminById((int) $id);
        if ($eleve === null) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }
        $this->render('admin/eleveDetail', [
            'eleve' => $eleve,
            'base' => $this->base(),
            'csrf' => $this->csrf(),
            'notice' => $this->notice(),
        ], 'Fiche élève');
    }

    public function verifyEmail(string $id): void
    {
        if (!$this->validCsrf((string) ($this->app->request()->data->csrf ?? ''))) {
            $this->redirectDetailNotice((int) $id, 'error', 'Session expirée. Rechargez la page puis réessayez.');
            return;
        }

        if (!(new EleveModel($this->db))->verifyEmail((int) $id)) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }

        $this->redirectDetailNotice((int) $id, 'success', 'L’adresse e-mail a été vérifiée et la date a été enregistrée.');
    }

    public function createForm(): void
    {
        $this->renderForm('create', null, [], null);
    }

    public function create(): void
    {
        $data = $this->app->request()->data;
        $old = $this->readFields($data);
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirm ?? '');
        $error = $this->validateFields($old);
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) {
            $error = 'Session expirée. Rechargez la page puis réessayez.';
        } elseif ($error === null && strlen($password) < 8) {
            $error = 'Le mot de passe temporaire doit contenir au moins 8 caractères.';
        } elseif ($error === null && $password !== $confirmation) {
            $error = 'Les mots de passe ne correspondent pas.';
        }
        if ($error !== null) {
            $this->renderForm('create', null, $old, $error);
            return;
        }

        try {
            (new EleveModel($this->db))->createAdmin(
                $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['nom'], $old['prenom'],
                $old['date_naissance'], $old['sexe'], $old['telephone'], $old['adresse'], $old['classe_id']
            );
        } catch (\PDOException $exception) {
            $message = strpos(strtolower($exception->getMessage()), 'unique') !== false
                ? 'Cette adresse e-mail est déjà utilisée.'
                : 'La création a échoué. Vérifiez les informations et la base de données.';
            $this->renderForm('create', null, $old, $message);
            return;
        }

        $this->redirectNotice('success', 'Le compte élève a été créé.');
    }

    public function editForm(string $id): void
    {
        $eleve = (new EleveModel($this->db))->getAdminById((int) $id);
        if ($eleve === null) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }
        $this->renderForm('edit', $eleve, [], null);
    }

    public function update(string $id): void
    {
        $eleveId = (int) $id;
        $model = new EleveModel($this->db);
        $eleve = $model->getAdminById($eleveId);
        if ($eleve === null) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        $fields = $this->readFields($data);
        $error = !$this->validCsrf((string) ($data->csrf ?? ''))
            ? 'Session expirée. Rechargez la page puis réessayez.'
            : $this->validateFields($fields);
        if ($error !== null) {
            $this->renderForm('edit', $eleve, $fields, $error);
            return;
        }

        try {
            $emailChange = (new AdminModel($this->db))->updateEleve(
                $eleveId, $fields['email'], $fields['nom'], $fields['prenom'], $fields['date_naissance'],
                $fields['sexe'], $fields['telephone'], $fields['adresse'], $fields['classe_id']
            );
        } catch (\PDOException $exception) {
            $message = strpos(strtolower($exception->getMessage()), 'unique') !== false
                ? 'Cette adresse e-mail est déjà utilisée.'
                : 'La modification a échoué. Vérifiez les informations et la base de données.';
            $this->renderForm('edit', $eleve, $fields, $message);
            return;
        } catch (\RuntimeException $exception) {
            $this->renderForm('edit', $eleve, $fields, $exception->getMessage());
            return;
        }

        if ($emailChange === null) {
            $this->redirectNotice('success', 'Les informations de l’élève ont été modifiées.');
            return;
        }

        $sent = $this->verificationMailer->send($emailChange['email'], $emailChange['token']);
        $message = $sent
            ? 'Les informations ont été modifiées. L’adresse actuelle reste active jusqu’à la confirmation de la nouvelle adresse.'
            : 'Les autres informations ont été modifiées, mais l’adresse actuelle est conservée. L’envoi du lien à la nouvelle adresse a échoué.';
        $this->redirectNotice($sent ? 'success' : 'error', $message);
    }

    public function deleteConfirmation(string $id): void
    {
        $eleve = (new EleveModel($this->db))->getAdminById((int) $id);
        if ($eleve === null) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }
        $this->render('admin/eleveDelete', [
            'eleve' => $eleve,
            'csrf' => $this->csrf(),
            'base' => $this->base(),
        ], 'Confirmer la suppression');
    }

    public function delete(string $id): void
    {
        if (!$this->validCsrf((string) ($this->app->request()->data->csrf ?? ''))) {
            $this->redirectNotice('error', 'Session expirée. Rechargez la page puis réessayez.');
            return;
        }
        $user = $this->session->get('user');
        $actorUserId = is_array($user) && isset($user['id']) ? (int) $user['id'] : null;
        if (!(new EleveModel($this->db))->softDeleteAdmin((int) $id, $actorUserId)) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }
        $this->redirectNotice('success', 'L’élève a été supprimé des listes actives et son compte a été désactivé. Son historique est conservé.');
    }

    /**
     * @param \flight\util\Collection|array<string, mixed>|null $eleve
     * @param array<string, string|int> $old
     */
    private function renderForm(string $mode, $eleve, array $old, ?string $error): void
    {
        $classes = (new AdminModel($this->db))->getClasses();
        $this->render('admin/eleveForm', [
            'mode' => $mode,
            'eleve' => $eleve,
            'old' => $old,
            'error' => $error,
            'classes' => $classes,
            'csrf' => $this->csrf(),
            'base' => $this->base(),
        ], $mode === 'create' ? 'Nouvel élève' : 'Modifier un élève');
    }

    /** @return array{email:string,nom:string,prenom:string,date_naissance:string,sexe:string,telephone:string,adresse:string,classe_id:int} */
    private function readFields(\flight\util\Collection $data): array
    {
        return [
            'email' => strtolower(trim((string) ($data->email ?? ''))),
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'date_naissance' => trim((string) ($data->date_naissance ?? '')),
            'sexe' => trim((string) ($data->sexe ?? '')),
            'telephone' => trim((string) ($data->telephone ?? '')),
            'adresse' => trim((string) ($data->adresse ?? '')),
            'classe_id' => (int) ($data->classe_id ?? 0),
        ];
    }

    /** @param array{email:string,nom:string,prenom:string,date_naissance:string,sexe:string,telephone:string,adresse:string,classe_id:int} $fields */
    private function validateFields(array $fields): ?string
    {
        if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 254) {
            return 'Adresse e-mail invalide.';
        }
        if ($fields['nom'] === '' || strlen($fields['nom']) > 100 || $fields['prenom'] === '' || strlen($fields['prenom']) > 100) {
            return 'Le nom et le prénom sont obligatoires (100 caractères maximum).';
        }
        if (!in_array($fields['sexe'], ['', 'M', 'F'], true)) {
            return 'Valeur de sexe invalide.';
        }
        if ($fields['date_naissance'] !== '' && !$this->validDate($fields['date_naissance'])) {
            return 'Date de naissance invalide.';
        }
        if (strlen($fields['telephone']) > 30 || strlen($fields['adresse']) > 250) {
            return 'Le téléphone ou l’adresse dépasse la longueur maximale.';
        }
        if ($fields['classe_id'] < 0 || ($fields['classe_id'] > 0 && !(new EleveModel($this->db))->classExists($fields['classe_id']))) {
            return 'Classe sélectionnée invalide.';
        }

        return null;
    }

    /** @param array<string, mixed> $data */
    private function render(string $template, array $data, string $title): void
    {
        $content = $this->app->view()->fetch($template, $data);
        $user = $this->session->get('user');
        $this->app->render('layout', [
            'title' => $title,
            'page' => 'admin',
            'user' => is_array($user) ? $user : [],
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $this->base(),
        ]);
    }

    /** @return array{type: string, message: string}|null */
    private function notice(): ?array
    {
        $query = $this->app->request()->query;
        foreach (['success', 'error'] as $type) {
            $message = $query->{$type} ?? null;
            if (is_string($message) && $message !== '') {
                return ['type' => $type, 'message' => $message];
            }
        }
        return null;
    }

    private function redirectNotice(string $type, string $message): void
    {
        $this->app->redirect($this->base() . '/admin/eleves?' . http_build_query([$type => $message]));
    }

    private function redirectDetailNotice(int $id, string $type, string $message): void
    {
        $this->app->redirect($this->base() . '/admin/eleves/' . $id . '/fiche?' . http_build_query([$type => $message]));
    }

    private function base(): string
    {
        return rtrim($this->app->request()->base, '/');
    }

    private function verificationFilter(string $value): string
    {
        return in_array($value, ['verified', 'pending'], true) ? $value : 'all';
    }

    private function validCsrf(string $token): bool
    {
        $stored = $this->session->get('csrf');
        return is_string($stored) && hash_equals($stored, $token);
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

    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
