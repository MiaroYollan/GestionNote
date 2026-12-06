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
        $row = $this->db->fetchRow(
            'SELECT id FROM eleves WHERE utilisateur_id = ? AND supprime_le IS NULL',
            [(int) $user['id']]
        );
        return empty($row) ? null : (int) $row['id'];
    }

    /** Identifiant de la fiche professeur liée à ce compte (ou null). */
    public function professeurIdOf(array $user): ?int
    {
        $row = $this->db->fetchRow(
            'SELECT id FROM professeurs WHERE utilisateur_id = ? AND supprime_le IS NULL',
            [(int) $user['id']]
        );
        return empty($row) ? null : (int) $row['id'];
    }

    /**
     * Admin : tout. Élève : lui-même. Professeur : les élèves de ses classes.
     */
    public function canViewEleve(array $user, int $eleveId): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }

        if ($user['role'] === 'eleve') {
            return $this->eleveIdOf($user) === $eleveId;
        }

        if ($user['role'] === 'professeur') {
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
        if ($user['role'] === 'admin') {
            return true;
        }

        if ($user['role'] === 'professeur') {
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
        if ($user['role'] === 'admin') {
            return true;
        }

        if ($user['role'] === 'professeur') {
            $profId = $this->professeurIdOf($user);
            return $profId !== null && $this->exists(
                'SELECT 1 FROM enseignements WHERE classe_id = ? AND professeur_id = ?',
                [$classeId, $profId]
            );
        }

        if ($user['role'] === 'eleve') {
            $eleveId = $this->eleveIdOf($user);
            return $eleveId !== null && $this->exists(
                'SELECT 1 FROM inscriptions WHERE classe_id = ? AND eleve_id = ?',
                [$classeId, $eleveId]
            );
        }

        return false;
    }

    private function exists(string $sql, array $params): bool
    {
        return !empty($this->db->fetchRow($sql, $params));
    }
}