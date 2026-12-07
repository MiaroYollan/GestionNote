<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

final class AccessPolicy
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** Identifiant de la fiche élève liée à ce compte (ou null). */
    public function eleveIdOf(array $user): ?int
    {
        $userId = $this->userIdOf($user);
        if ($userId === null) {
            return null;
        }

        $row = $this->db->fetchRow(
            'SELECT id FROM eleves WHERE utilisateur_id = ? AND supprime_le IS NULL',
            [$userId]
        );
        return empty($row) ? null : (int) $row['id'];
    }

    /** Identifiant de la fiche professeur liée à ce compte (ou null). */
    public function professeurIdOf(array $user): ?int
    {
        $userId = $this->userIdOf($user);
        if ($userId === null) {
            return null;
        }

        $row = $this->db->fetchRow(
            'SELECT id FROM professeurs WHERE utilisateur_id = ? AND supprime_le IS NULL',
            [$userId]
        );
        return empty($row) ? null : (int) $row['id'];
    }

    /**
     * Admin : tout. Élève : lui-même. Professeur : les élèves de ses classes.
     */
    public function canViewEleve(array $user, int $eleveId): bool
    {
        if ($eleveId < 1) {
            return false;
        }

        $role = $user['role'] ?? null;
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'eleve') {
            return $this->eleveIdOf($user) === $eleveId;
        }

        if ($role === 'professeur') {
            $profId = $this->professeurIdOf($user);
            return $profId !== null && $this->exists(
                'SELECT 1
                 FROM inscriptions i
                 JOIN enseignements e ON e.classe_id = i.classe_id
                 WHERE i.eleve_id = ? AND e.professeur_id = ?
                 LIMIT 1',
                [$eleveId, $profId]
            );
        }

        return false;
    }

    /**
     * Admin : tout. Professeur : ses propres enseignements. Élève : jamais.
     * Sert à créer une évaluation ou saisir des notes.
     */
    public function canManageEnseignement(array $user, int $enseignementId): bool
    {
        if ($enseignementId < 1) {
            return false;
        }

        $role = $user['role'] ?? null;
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'professeur') {
            $profId = $this->professeurIdOf($user);
            return $profId !== null && $this->exists(
                'SELECT 1 FROM enseignements WHERE id = ? AND professeur_id = ?',
                [$enseignementId, $profId]
            );
        }

        return false;
    }

    /**
     * Admin : tout. Professeur : les classes où il enseigne.
     * Élève : la classe où il est inscrit.
     */
    public function canViewClasse(array $user, int $classeId): bool
    {
        if ($classeId < 1) {
            return false;
        }

        $role = $user['role'] ?? null;
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'professeur') {
            $profId = $this->professeurIdOf($user);
            return $profId !== null && $this->exists(
                'SELECT 1 FROM enseignements WHERE classe_id = ? AND professeur_id = ?',
                [$classeId, $profId]
            );
        }

        if ($role === 'eleve') {
            $eleveId = $this->eleveIdOf($user);
            return $eleveId !== null && $this->exists(
                'SELECT 1 FROM inscriptions WHERE classe_id = ? AND eleve_id = ?',
                [$classeId, $eleveId]
            );
        }

        return false;
    }

    private function userIdOf(array $user): ?int
    {
        $userId = filter_var($user['id'] ?? null, FILTER_VALIDATE_INT);
        return is_int($userId) && $userId > 0 ? $userId : null;
    }

    private function exists(string $sql, array $params): bool
    {
        return !empty($this->db->fetchRow($sql, $params));
    }
}