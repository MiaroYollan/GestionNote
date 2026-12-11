<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AdminModel;
use App\Utils\Config;
use App\Utils\EmailVerificationMailer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class AdminController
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
        $model = new AdminModel($this->db);
        $base = rtrim((string) $this->app->request()->base, '/');
        $verification = (string) ($this->app->request()->query->verification ?? 'all');
        if (!in_array($verification, ['verified', 'pending'], true)) {
            $verification = 'all';
        }
        $content = $this->app->view()->fetch('admin/gestion', [
            'annees' => $model->getAnnees(),
            'classes' => $model->getClasses(),
            'matieres' => $model->getMatieres(),
            'eleves' => $model->getEleves($verification),
            'verification' => $verification,
            'notice' => $this->noticeFromQuery(),
            'base' => $base,
            'csrf' => $this->csrf(),
        ]);
        $user = $this->session->get('user');
        $this->app->render('layout', [
            'title' => 'Gestion administrative',
            'page' => 'admin',
            'user' => is_array($user) ? $user : [],
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $base,
        ]);
    }

    public function trash(): void
    {
        $base = rtrim((string) $this->app->request()->base, '/');
        $contents = (new AdminModel($this->db))->getTrashContents();
        $content = $this->app->view()->fetch('admin/trash', [
            'eleves' => $contents['eleves'],
            'matieres' => $contents['matieres'],
            'professeurs' => $contents['professeurs'],
            'evaluations' => $contents['evaluations'],
            'base' => $base,
            'csrf' => $this->csrf(),
            'notice' => $this->noticeFromQuery(),
        ]);
        $user = $this->session->get('user');
        $this->app->render('layout', [
            'title' => 'Corbeille',
            'page' => 'trash',
            'user' => is_array($user) ? $user : [],
            'content' => $content,
            'csrf' => $this->csrf(),
            'base' => $base,
        ]);
    }

    public function restoreTrashItem(): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) {
            $this->redirectTrashNotice('error', 'Session expirée. Rechargez la page puis réessayez.');
            return;
        }

        $type = (string) ($data->type ?? '');
        $id = filter_var($data->id ?? null, FILTER_VALIDATE_INT);
        if (!in_array($type, ['eleve', 'professeur', 'matiere', 'evaluation'], true) || !is_int($id) || $id < 1) {
            $this->redirectTrashNotice('error', 'Élément à restaurer invalide.');
            return;
        }

        try {
            $restored = (new AdminModel($this->db))->restoreTrashedItem($type, $id, $this->actorUserId());
        } catch (\RuntimeException $error) {
            $this->redirectTrashNotice('error', $error->getMessage());
            return;
        } catch (\Throwable $error) {
            $this->redirectTrashNotice('error', 'La restauration a échoué. Réessayez plus tard.');
            return;
        }
        $this->redirectTrashNotice(
            $restored ? 'success' : 'error',
            $restored ? 'Élément restauré.' : 'Cet élément n’est plus dans la corbeille ou ses dépendances sont encore archivées.'
        );
    }

    public function permanentlyDeleteTrashItem(): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) {
            $this->redirectTrashNotice('error', 'Session expirée. Rechargez la page puis réessayez.');
            return;
        }

        $type = (string) ($data->type ?? '');
        $id = filter_var($data->id ?? null, FILTER_VALIDATE_INT);
        if (!in_array($type, ['eleve', 'professeur', 'matiere', 'evaluation'], true) || !is_int($id) || $id < 1) {
            $this->redirectTrashNotice('error', 'Élément à supprimer invalide.');
            return;
        }

        try {
            $deleted = (new AdminModel($this->db))->permanentlyDeleteTrashedItem($type, $id, $this->actorUserId());
        } catch (\RuntimeException $error) {
            $this->redirectTrashNotice('error', $error->getMessage());
            return;
        } catch (\Throwable $error) {
            $this->redirectTrashNotice('error', 'La suppression définitive a échoué. Réessayez plus tard.');
            return;
        }
        $this->redirectTrashNotice(
            $deleted ? 'success' : 'error',
            $deleted ? 'Élément supprimé définitivement.' : 'Cet élément n’est plus dans la corbeille.'
        );
    }

    public function saveClasse(?string $id = null): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) { $this->finish('error', 'Session expirée. Rechargez la page.'); return; }
        $anneeId = (int) ($data->annee_scolaire_id ?? 0);
        $nom = trim((string) ($data->nom ?? ''));
        $niveau = trim((string) ($data->niveau ?? ''));
        $annees = (new AdminModel($this->db))->getAnnees();
        $validYear = false;
        foreach ($annees as $annee) { if ((int) $annee['id'] === $anneeId) { $validYear = true; break; } }
        if (!$validYear || $nom === '') { $this->finish('error', 'Choisissez une année scolaire et renseignez le nom de la classe.'); return; }
        try {
            $model = new AdminModel($this->db);
            if ($id === null) { $model->createClasse($anneeId, $nom, $niveau === '' ? null : $niveau); }
            else { $model->updateClasse((int) $id, $anneeId, $nom, $niveau === '' ? null : $niveau); }
        } catch (\PDOException $error) {
            $this->finish('error', 'Cette classe existe déjà pour cette année scolaire.'); return;
        } catch (\RuntimeException $error) {
            $this->finish('error', $error->getMessage()); return;
        }
        $this->finish('success', 'Classe enregistrée.');
    }

    public function deleteClasse(string $id): void
    {
        if (!$this->validCsrf((string) ($this->app->request()->data->csrf ?? ''))) { $this->finish('error', 'Session expirée. Rechargez la page.'); return; }
        try {
            $deleted = (new AdminModel($this->db))->deleteClasseIfUnused((int) $id, $this->actorUserId());
        } catch (\PDOException $error) {
            $deleted = false;
        }
        $this->finish($deleted ? 'success' : 'error', $deleted ? 'Classe supprimée.' : 'Suppression impossible : cette classe est utilisée par des inscriptions, des matières ou des enseignements.');
    }

    public function saveMatiere(?string $id = null): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) { $this->finish('error', 'Session expirée. Rechargez la page.'); return; }
        $code = strtoupper(trim((string) ($data->code ?? '')));
        $nom = trim((string) ($data->nom ?? ''));
        $classeId = (int) ($data->classe_id ?? 0);
        $description = trim((string) ($data->description ?? ''));
        $model = new AdminModel($this->db);
        $classExists = false;
        foreach ($model->getClasses() as $classe) { if ((int) $classe['id'] === $classeId) { $classExists = true; break; } }
        if (!preg_match('/^[A-Z0-9_-]{2,20}$/', $code) || $nom === '' || !$classExists) { $this->finish('error', 'Code, nom ou classe de la matière invalide.'); return; }
        try {
            if ($id === null) { $model->createMatiere($code, $nom, $classeId, $description === '' ? null : $description); }
            else { $model->updateMatiere((int) $id, $code, $nom, $classeId, $description === '' ? null : $description); }
        } catch (\PDOException $error) {
            $this->finish('error', 'Ce code matière est déjà utilisé.'); return;
        } catch (\RuntimeException $error) {
            $this->finish('error', $error->getMessage()); return;
        }
        $this->finish('success', 'Matière enregistrée.');
    }

    public function deleteMatiere(string $id): void
    {
        if (!$this->validCsrf((string) ($this->app->request()->data->csrf ?? ''))) { $this->finish('error', 'Session expirée. Rechargez la page.'); return; }
        (new AdminModel($this->db))->archiveMatiere((int) $id, $this->actorUserId());
        $this->finish('success', 'Matière archivée.');
    }

    public function updateEleve(string $id): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf ?? ''))) { $this->finish('error', 'Session expirée. Rechargez la page.'); return; }
        $email = strtolower(trim((string) ($data->email ?? '')));
        $nom = trim((string) ($data->nom ?? ''));
        $prenom = trim((string) ($data->prenom ?? ''));
        $birth = trim((string) ($data->date_naissance ?? ''));
        $sexe = trim((string) ($data->sexe ?? ''));
        $telephone = trim((string) ($data->telephone ?? ''));
        $adresse = trim((string) ($data->adresse ?? ''));
        $classeId = (int) ($data->classe_id ?? 0);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $nom === '' || $prenom === '' || $classeId < 0 || !in_array($sexe, ['', 'M', 'F'], true) || ($birth !== '' && !$this->validDate($birth))) {
            $this->finish('error', 'Vérifiez le nom, le prénom, l’e-mail, la date de naissance et le sexe.'); return;
        }
        try {
            $emailChange = (new AdminModel($this->db))->updateEleve((int) $id, $email, $nom, $prenom, $birth === '' ? null : $birth, $sexe === '' ? null : $sexe, $telephone === '' ? null : $telephone, $adresse === '' ? null : $adresse, $classeId);
        } catch (\PDOException $error) {
            $detail = strtolower($error->getMessage());
            if (strpos($detail, 'unique') !== false) {
                $message = 'Cet e-mail est déjà attribué à un autre compte.';
            } elseif (strpos($detail, 'inscriptions_transferts') !== false) {
                $message = 'La base doit être mise à jour. Exécutez php runway migrate puis réessayez.';
            } else {
                $message = 'La mise à jour a échoué. Vérifiez les informations saisies et la base de données.';
            }
            $this->finish('error', $message); return;
        } catch (\RuntimeException $error) {
            $this->finish('error', $error->getMessage()); return;
        }
        if ($emailChange === null) {
            $this->finish('success', 'Informations et classe de l’élève mises à jour.');
            return;
        }

        $sent = $this->verificationMailer->send($emailChange['email'], $emailChange['token']);
        $this->finish(
            $sent ? 'success' : 'error',
            $sent
                ? 'Les informations sont à jour. L’adresse actuelle reste active jusqu’à la confirmation de la nouvelle adresse.'
                : 'Les autres informations sont à jour, mais l’adresse actuelle est conservée. L’envoi du lien à la nouvelle adresse a échoué.'
        );
    }

    private function finish(string $type, string $message): void
    {
        $this->app->redirect(rtrim($this->app->request()->base, '/') . '/admin/gestion?' . http_build_query([$type => $message]));
    }

    private function redirectTrashNotice(string $type, string $message): void
    {
        $this->app->redirect(rtrim($this->app->request()->base, '/') . '/admin/corbeille?' . http_build_query([$type => $message]));
    }

    /** @return array{type: string, message: string}|null */
    private function noticeFromQuery(): ?array
    {
        $query = $this->app->request()->query;
        foreach (['success', 'error'] as $type) {
            $message = $query->{$type} ?? null;
            if (is_string($message) && $message !== '') { return ['type' => $type, 'message' => $message]; }
        }
        return null;
    }

    private function validCsrf(string $token): bool
    {
        $stored = $this->session->get('csrf');
        return is_string($stored) && hash_equals($stored, $token);
    }

    private function csrf(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) { $token = bin2hex(random_bytes(32)); $this->session->set('csrf', $token); }
        return $token;
    }

    private function actorUserId(): ?int
    {
        $user = $this->session->get('user');
        return is_array($user) && isset($user['id']) ? (int) $user['id'] : null;
    }

    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
