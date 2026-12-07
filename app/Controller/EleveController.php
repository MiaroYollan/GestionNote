<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClasseModel;
use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class EleveController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private AccessPolicy $policy;

    public function __construct(Engine $app, SimplePdo $db, Session $session, AccessPolicy $policy)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->policy = $policy;
    }

    /** API JSON d'une fiche élève : le droit est vérifié selon le rôle. */
    public function show(string $id): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect($this->basePath() . '/login');
            return;
        }

        $eleveId = $this->positiveInt($id) ?? 0;
        if (!$this->policy->canViewEleve($user, $eleveId)) {
            $this->app->halt(403, 'Accès refusé.');
            return;
        }

        $student = $this->db->fetchRow(
            'SELECT id, matricule, nom, prenom, date_naissance, sexe, telephone, adresse
             FROM eleves
             WHERE id = ? AND supprime_le IS NULL',
            [$eleveId]
        );
        if ($student === null) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }

        $this->app->json($student, 200, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    /** Fiche élève de l'espace professeur : identité, moyennes et historique des notes. */
    public function detail(string $id): void
    {
        $user = $this->session->get('user');
        if (!is_array($user)) {
            $this->app->redirect($this->basePath() . '/login');
            return;
        }
        if (!in_array($user['role'] ?? null, ['professeur', 'admin'], true)) {
            $this->app->halt(403, 'Accès réservé au personnel.');
            return;
        }

        $eleveId = $this->positiveInt($id);
        $query = $this->app->request()->query;
        $classeId = $this->positiveInt($query->classe_id ?? null);
        if ($eleveId === null || $classeId === null) {
            $this->app->halt(404, 'Élève ou classe introuvable.');
            return;
        }
        if (!$this->policy->canManageEleve($user, $eleveId, $classeId)) {
            $this->app->halt(403, 'Vous ne pouvez pas consulter la fiche de cet élève.');
            return;
        }

        $student = $this->db->fetchRow(
            'SELECT el.id, el.matricule, el.nom, el.prenom, el.date_naissance, el.sexe,
                    el.telephone, el.adresse, u.email,
                    i.id AS inscription_id, i.statut, i.date_inscription,
                    c.id AS classe_id, c.nom AS classe
             FROM eleves el
             JOIN utilisateurs u ON u.id = el.utilisateur_id
             JOIN inscriptions i ON i.eleve_id = el.id AND i.classe_id = ?
             JOIN classes c ON c.id = i.classe_id
             WHERE el.id = ? AND el.supprime_le IS NULL',
            [$classeId, $eleveId]
        );
        if ($student === null) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }

        $model = new ClasseModel($this->db);
        $inscriptionId = (int) $student['inscription_id'];
        // Toutes les matières de la classe : le professeur suit l'élève dans son ensemble.
        $enseignements = $model->enseignements($classeId, null);
        $periodes = $model->periodes($classeId);
        $matiere = $this->allowedId($query->matiere ?? null, $enseignements);
        $periode = $this->allowedId($query->periode ?? null, $periodes);

        $csrf = $this->csrfToken();
        $base = $this->basePath();
        $content = $this->app->view()->fetch('eleve/show', [
            'student' => $student->getData(),
            'averages' => $model->studentAverages($inscriptionId),
            'notes' => $model->studentNotes($inscriptionId, $matiere, $periode),
            'enseignements' => $enseignements,
            'periodes' => $periodes,
            'matiere' => $matiere,
            'periode' => $periode,
            'base' => $base,
        ]);
        $this->app->render('layout', [
            'title' => 'Fiche élève',
            'page' => 'classes',
            'user' => $user,
            'csrf' => $csrf,
            'base' => $base,
            'content' => $content,
            'hideSearch' => true,
        ]);
    }

    /**
     * @param mixed $value
     * @param array<int, array<string, mixed>> $allowed
     */
    private function allowedId($value, array $allowed): ?int
    {
        $id = $this->positiveInt($value);
        foreach ($allowed as $row) {
            if ($id !== null && (int) $row['id'] === $id) {
                return $id;
            }
        }

        return null;
    }

    /** @param mixed $value */
    private function positiveInt($value): ?int
    {
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        return is_int($id) && $id > 0 ? $id : null;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }

    private function basePath(): string
    {
        return rtrim((string) $this->app->request()->base, '/');
    }
}
