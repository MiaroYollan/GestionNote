<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * Example ActiveRecord model for the posts table.
 *
 * @property int          $id
 * @property int          $utilisateur_id
 * @property string       $matricule
 * @property string       $nom  
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class EleveModel extends ActiveRecord
{
    private SimplePdo $db;

    /**
     * @param SimplePdo $databaseConnection Database connection
     */
    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'eleves');
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getAdminPage(int $limit, int $offset, string $verification = 'all'): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        return $this->db->fetchAll(
            "SELECT e.id, e.matricule, e.nom, e.prenom, e.date_naissance, e.sexe,
                    e.telephone, u.email, u.email_verifie, u.email_verifie_le,
                    j.email_a_verifier AS email_en_attente,
                    (SELECT c.nom || ' (' || a.libelle || ')' FROM inscriptions i
                     JOIN classes c ON c.id = i.classe_id
                     JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
                     WHERE i.eleve_id = e.id AND i.statut IN ('inscrit','redoublant')
                       AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)
                     ORDER BY i.date_inscription DESC, i.id DESC LIMIT 1) AS classe
             FROM eleves e JOIN utilisateurs u ON u.id = e.utilisateur_id
             LEFT JOIN jetons_verification_email j ON j.utilisateur_id = u.id
             WHERE e.supprime_le IS NULL AND u.supprime_le IS NULL" . $this->verificationCondition($verification) . "
             ORDER BY e.nom, e.prenom, e.id
             LIMIT " . $limit . ' OFFSET ' . $offset
        );
    }

    public function getAdminCount(string $verification = 'all'): int
    {
        $row = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM eleves e JOIN utilisateurs u ON u.id = e.utilisateur_id
             WHERE e.supprime_le IS NULL AND u.supprime_le IS NULL' . $this->verificationCondition($verification)
        );

        return $row === null ? 0 : (int) $row['total'];
    }

    private function verificationCondition(string $verification): string
    {
        if ($verification === 'verified') {
            return ' AND u.email_verifie = 1';
        }
        if ($verification === 'pending') {
            return ' AND u.email_verifie = 0';
        }

        return '';
    }

    /** @return \flight\util\Collection|array<string, mixed>|null */
    public function getAdminById(int $id)
    {
        return $this->db->fetchRow(
            "SELECT e.id, e.utilisateur_id, e.matricule, e.nom, e.prenom, e.date_naissance,
                    e.sexe, e.telephone, e.adresse, u.email, u.email_verifie, u.email_verifie_le,
                    j.email_a_verifier AS email_en_attente,
                    (SELECT i.classe_id FROM inscriptions i WHERE i.eleve_id = e.id
                     AND i.statut IN ('inscrit','redoublant')
                     AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)
                     ORDER BY i.date_inscription DESC, i.id DESC LIMIT 1) AS classe_id,
                    (SELECT c.nom || ' (' || a.libelle || ')' FROM inscriptions i
                     JOIN classes c ON c.id = i.classe_id JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
                     WHERE i.eleve_id = e.id AND i.statut IN ('inscrit','redoublant')
                       AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)
                     ORDER BY i.date_inscription DESC, i.id DESC LIMIT 1) AS classe
             FROM eleves e JOIN utilisateurs u ON u.id = e.utilisateur_id
             LEFT JOIN jetons_verification_email j ON j.utilisateur_id = u.id
             WHERE e.id = ? AND e.supprime_le IS NULL AND u.supprime_le IS NULL",
            [$id]
        );
    }

    public function classExists(int $id): bool
    {
        return $id > 0 && $this->db->fetchRow('SELECT id FROM classes WHERE id = ?', [$id]) !== null;
    }

    public function verifyEmail(int $id): bool
    {
        $this->db->runQuery(
            'UPDATE utilisateurs
             SET email_verifie = 1, email_verifie_le = CURRENT_TIMESTAMP
             WHERE id = (SELECT utilisateur_id FROM eleves WHERE id = ? AND supprime_le IS NULL)
               AND supprime_le IS NULL',
            [$id]
        );
        $this->db->runQuery(
            'DELETE FROM jetons_verification_email
             WHERE utilisateur_id = (SELECT utilisateur_id FROM eleves WHERE id = ?)',
            [$id]
        );

        return $this->db->fetchRow(
            'SELECT u.id FROM utilisateurs u
             JOIN eleves e ON e.utilisateur_id = u.id
             WHERE e.id = ? AND e.supprime_le IS NULL AND u.supprime_le IS NULL AND u.email_verifie = 1',
            [$id]
        ) !== null;
    }

    public function createAdmin(
        string $email,
        string $passwordHash,
        string $nom,
        string $prenom,
        ?string $dateNaissance,
        ?string $sexe,
        ?string $telephone,
        ?string $adresse,
        int $classeId
    ): int {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                "INSERT INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie)
                 VALUES (?, ?, (SELECT id FROM roles WHERE nom = 'eleve'), 0)",
                [$email, $passwordHash]
            );
            $userId = (int) $this->db->lastInsertId();
            $this->db->runQuery(
                'INSERT INTO eleves (utilisateur_id, matricule, nom, prenom, date_naissance, sexe, telephone, adresse)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, 'TMP' . $userId, $nom, $prenom, $dateNaissance, $sexe, $telephone, $adresse]
            );
            $eleveId = (int) $this->db->lastInsertId();
            $this->db->runQuery('UPDATE eleves SET matricule = ? WHERE id = ?', [sprintf('ETU%04d', $eleveId), $eleveId]);
            if ($classeId > 0) {
                $this->db->runQuery('INSERT INTO inscriptions (eleve_id, classe_id) VALUES (?, ?)', [$eleveId, $classeId]);
            }
            $this->db->commit();

            return $eleveId;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function softDeleteAdmin(int $id, ?int $actorUserId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $row = $this->db->fetchRow('SELECT utilisateur_id FROM eleves WHERE id = ? AND supprime_le IS NULL', [$id]);
            if ($row === null) {
                $this->db->rollBack();
                return false;
            }
            $this->db->runQuery("UPDATE eleves SET supprime_le = datetime('now') WHERE id = ?", [$id]);
            $this->db->runQuery("UPDATE utilisateurs SET supprime_le = datetime('now'), actif = 0 WHERE id = ?", [(int) $row['utilisateur_id']]);
            (new AuditLogModel($this->db))->record(
                'SOFT_DELETE',
                $actorUserId,
                (int) $row['utilisateur_id'],
                'eleve',
                $id
            );
            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
