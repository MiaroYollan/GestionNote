<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/** Admin operations that span the academic and student tables. */
final class AdminModel extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
        parent::__construct($db, 'classes');
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getClasses(): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.nom, c.niveau, c.annee_scolaire_id, a.libelle AS annee,
                    (SELECT COUNT(*) FROM inscriptions i WHERE i.classe_id = c.id) AS nb_eleves,
                    (SELECT COUNT(*) FROM enseignements e WHERE e.classe_id = c.id) AS nb_enseignements,
                    (SELECT COUNT(*) FROM matieres m WHERE m.classe_id = c.id) AS nb_matieres
             FROM classes c JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
             ORDER BY a.date_debut DESC, c.nom'
        );
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getAnnees(): array
    {
        return $this->db->fetchAll('SELECT id, libelle, courante FROM annees_scolaires ORDER BY date_debut DESC');
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getMatieres(): array
    {
        return $this->db->fetchAll(
            'SELECT m.id, m.code, m.nom, m.description, m.classe_id, c.nom AS classe,
                    (SELECT COUNT(*) FROM enseignements e WHERE e.matiere_id = m.id) AS nb_enseignements
             FROM matieres m LEFT JOIN classes c ON c.id = m.classe_id
             WHERE m.supprime_le IS NULL ORDER BY m.code'
        );
    }

    /** @return array{eleves: array<int, \flight\util\Collection|array<string, mixed>>, professeurs: array<int, \flight\util\Collection|array<string, mixed>>, matieres: array<int, \flight\util\Collection|array<string, mixed>>, evaluations: array<int, \flight\util\Collection|array<string, mixed>>} */
    public function getTrashContents(): array
    {
        return [
            'eleves' => $this->db->fetchAll(
                'SELECT e.id, e.matricule, e.nom, e.prenom, u.email,
                        COALESCE(e.supprime_le, u.supprime_le) AS supprime_le
                 FROM eleves e
                 JOIN utilisateurs u ON u.id = e.utilisateur_id
                 WHERE e.supprime_le IS NOT NULL OR u.supprime_le IS NOT NULL
                 ORDER BY COALESCE(e.supprime_le, u.supprime_le) DESC, e.nom, e.prenom'
            ),
            'matieres' => $this->db->fetchAll(
                'SELECT m.id, m.code, m.nom, c.nom AS classe, a.libelle AS annee, m.supprime_le
                 FROM matieres m
                 JOIN classes c ON c.id = m.classe_id
                 JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
                 WHERE m.supprime_le IS NOT NULL
                 ORDER BY m.supprime_le DESC, m.code'
            ),
            'professeurs' => $this->db->fetchAll(
                'SELECT p.id, p.prenom, p.nom, u.email,
                        COALESCE(p.supprime_le, u.supprime_le) AS supprime_le
                 FROM professeurs p
                 JOIN utilisateurs u ON u.id = p.utilisateur_id
                 WHERE p.supprime_le IS NOT NULL OR u.supprime_le IS NOT NULL
                 ORDER BY COALESCE(p.supprime_le, u.supprime_le) DESC, p.nom, p.prenom'
            ),
            'evaluations' => $this->db->fetchAll(
                'SELECT ev.id, ev.titre, ev.date_evaluation, ev.supprime_le,
                        m.nom AS matiere, c.nom AS classe
                 FROM evaluations ev
                 JOIN enseignements ens ON ens.id = ev.enseignement_id
                 JOIN matieres m ON m.id = ens.matiere_id
                 JOIN classes c ON c.id = ens.classe_id
                 WHERE ev.supprime_le IS NOT NULL
                 ORDER BY ev.supprime_le DESC, ev.date_evaluation DESC'
            ),
        ];
    }

    public function restoreTrashedItem(string $type, int $id, ?int $actorUserId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $targetUserId = null;
            if ($type === 'eleve') {
                $row = $this->db->fetchRow(
                    'SELECT e.utilisateur_id FROM eleves e JOIN utilisateurs u ON u.id = e.utilisateur_id
                     WHERE e.id = ? AND (e.supprime_le IS NOT NULL OR u.supprime_le IS NOT NULL)', [$id]
                );
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                $targetUserId = (int) $row['utilisateur_id'];
                $this->db->runQuery('UPDATE eleves SET supprime_le = NULL WHERE id = ?', [$id]);
                $this->db->runQuery('UPDATE utilisateurs SET supprime_le = NULL, actif = 1 WHERE id = ?', [$targetUserId]);
            } elseif ($type === 'professeur') {
                $row = $this->db->fetchRow(
                    'SELECT p.utilisateur_id FROM professeurs p JOIN utilisateurs u ON u.id = p.utilisateur_id
                     WHERE p.id = ? AND (p.supprime_le IS NOT NULL OR u.supprime_le IS NOT NULL)', [$id]
                );
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                $targetUserId = (int) $row['utilisateur_id'];
                $this->db->runQuery('UPDATE professeurs SET supprime_le = NULL WHERE id = ?', [$id]);
                $this->db->runQuery('UPDATE utilisateurs SET supprime_le = NULL, actif = 1 WHERE id = ?', [$targetUserId]);
            } elseif ($type === 'matiere') {
                $restored = $this->db->runQuery(
                    'UPDATE matieres SET supprime_le = NULL WHERE id = ? AND supprime_le IS NOT NULL', [$id]
                )->rowCount() === 1;
                if (!$restored) {
                    $this->db->rollBack();
                    return false;
                }
            } elseif ($type === 'evaluation') {
                $row = $this->db->fetchRow(
                    'SELECT ev.id FROM evaluations ev JOIN enseignements ens ON ens.id = ev.enseignement_id
                     JOIN matieres m ON m.id = ens.matiere_id JOIN professeurs p ON p.id = ens.professeur_id
                     JOIN utilisateurs u ON u.id = p.utilisateur_id
                     WHERE ev.id = ? AND ev.supprime_le IS NOT NULL
                       AND m.supprime_le IS NULL AND p.supprime_le IS NULL AND u.supprime_le IS NULL AND u.actif = 1', [$id]
                );
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                $this->db->runQuery('UPDATE evaluations SET supprime_le = NULL WHERE id = ?', [$id]);
            } else {
                $this->db->rollBack();
                throw new \InvalidArgumentException('Type d’élément invalide.');
            }

            (new AuditLogModel($this->db))->record('RESTORE', $actorUserId, $targetUserId, $type, $id);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function permanentlyDeleteTrashedItem(string $type, int $id, ?int $actorUserId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $targetUserId = null;
            if ($type === 'eleve') {
                $row = $this->db->fetchRow(
                    'SELECT e.utilisateur_id FROM eleves e JOIN utilisateurs u ON u.id = e.utilisateur_id
                     WHERE e.id = ? AND (e.supprime_le IS NOT NULL OR u.supprime_le IS NOT NULL)', [$id]
                );
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                $targetUserId = (int) $row['utilisateur_id'];
                $enrollments = $this->db->fetchRow('SELECT COUNT(*) AS total FROM inscriptions WHERE eleve_id = ?', [$id]);
                if ((int) ($enrollments['total'] ?? 0) > 0) {
                    throw new \RuntimeException('Suppression impossible : cet élève possède un historique d’inscriptions et de notes à préserver.');
                }
                $this->assertUserHasNoGradeReferences($targetUserId);
                (new AuditLogModel($this->db))->record('PERMANENT_DELETE', $actorUserId, $targetUserId, $type, $id);
                $this->db->runQuery('DELETE FROM eleves WHERE id = ?', [$id]);
                $this->db->runQuery('DELETE FROM utilisateurs WHERE id = ?', [$targetUserId]);
            } elseif ($type === 'professeur') {
                $row = $this->db->fetchRow(
                    'SELECT p.utilisateur_id FROM professeurs p JOIN utilisateurs u ON u.id = p.utilisateur_id
                     WHERE p.id = ? AND (p.supprime_le IS NOT NULL OR u.supprime_le IS NOT NULL)', [$id]
                );
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                $targetUserId = (int) $row['utilisateur_id'];
                $teachings = $this->db->fetchRow('SELECT COUNT(*) AS total FROM enseignements WHERE professeur_id = ?', [$id]);
                if ((int) ($teachings['total'] ?? 0) > 0) {
                    throw new \RuntimeException('Suppression impossible : ce professeur est lié à des enseignements.');
                }
                $this->assertUserHasNoGradeReferences($targetUserId);
                (new AuditLogModel($this->db))->record('PERMANENT_DELETE', $actorUserId, $targetUserId, $type, $id);
                $this->db->runQuery('DELETE FROM professeurs WHERE id = ?', [$id]);
                $this->db->runQuery('DELETE FROM utilisateurs WHERE id = ?', [$targetUserId]);
            } elseif ($type === 'matiere') {
                $row = $this->db->fetchRow('SELECT id FROM matieres WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                $teachings = $this->db->fetchRow('SELECT COUNT(*) AS total FROM enseignements WHERE matiere_id = ?', [$id]);
                if ((int) ($teachings['total'] ?? 0) > 0) {
                    throw new \RuntimeException('Suppression impossible : cette matière est liée à des enseignements.');
                }
                (new AuditLogModel($this->db))->record('PERMANENT_DELETE', $actorUserId, null, $type, $id);
                $this->db->runQuery('DELETE FROM matieres WHERE id = ?', [$id]);
            } elseif ($type === 'evaluation') {
                $row = $this->db->fetchRow('SELECT id FROM evaluations WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
                if ($row === null) {
                    $this->db->rollBack();
                    return false;
                }
                (new AuditLogModel($this->db))->record('PERMANENT_DELETE', $actorUserId, null, $type, $id);
                // Notes et historique associés sont supprimés par les contraintes ON DELETE CASCADE.
                $this->db->runQuery('DELETE FROM evaluations WHERE id = ?', [$id]);
            } else {
                $this->db->rollBack();
                throw new \InvalidArgumentException('Type d’élément invalide.');
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function assertUserHasNoGradeReferences(int $userId): void
    {
        $references = $this->db->fetchRow(
            'SELECT (SELECT COUNT(*) FROM notes WHERE saisi_par = ? OR modifie_par = ?) +
                    (SELECT COUNT(*) FROM historique_notes WHERE modifie_par = ?) AS total',
            [$userId, $userId, $userId]
        );
        if ((int) ($references['total'] ?? 0) > 0) {
            throw new \RuntimeException('Suppression impossible : ce compte est référencé dans l’historique des notes.');
        }
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getEleves(string $verification = 'all'): array
    {
        return $this->db->fetchAll(
            "SELECT e.id, e.utilisateur_id, e.matricule, e.nom, e.prenom, e.date_naissance,
                    e.sexe, e.telephone, e.adresse, u.email, u.email_verifie, u.email_verifie_le,
                    j.email_a_verifier AS email_en_attente,
                    (SELECT c.id FROM inscriptions ix JOIN classes c ON c.id = ix.classe_id
                     WHERE ix.eleve_id = e.id AND ix.statut IN ('inscrit','redoublant')
                       AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = ix.id AND t.retour_le IS NULL)
                     ORDER BY ix.date_inscription DESC, ix.id DESC LIMIT 1) AS classe_id,
                    (SELECT c.nom || ' (' || a.libelle || ')' FROM inscriptions ix
                     JOIN classes c ON c.id = ix.classe_id JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
                     WHERE ix.eleve_id = e.id AND ix.statut IN ('inscrit','redoublant')
                       AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = ix.id AND t.retour_le IS NULL)
                     ORDER BY ix.date_inscription DESC, ix.id DESC LIMIT 1) AS classe
             FROM eleves e JOIN utilisateurs u ON u.id = e.utilisateur_id
             LEFT JOIN jetons_verification_email j ON j.utilisateur_id = u.id
             WHERE e.supprime_le IS NULL AND u.supprime_le IS NULL" . $this->verificationCondition($verification) . "
             ORDER BY e.nom, e.prenom"
        );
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

    public function createClasse(int $anneeId, string $nom, ?string $niveau): void
    {
        $this->db->runQuery('INSERT INTO classes (annee_scolaire_id, nom, niveau) VALUES (?, ?, ?)', [$anneeId, $nom, $niveau]);
    }

    public function updateClasse(int $id, int $anneeId, string $nom, ?string $niveau): void
    {
        $current = $this->db->fetchRow(
            'SELECT c.annee_scolaire_id,
                    (SELECT COUNT(*) FROM evaluations ev JOIN enseignements ens ON ens.id = ev.enseignement_id WHERE ens.classe_id = c.id) AS evaluations
             FROM classes c WHERE c.id = ?', [$id]
        );
        if ($current === null) {
            throw new \RuntimeException('Classe introuvable.');
        }
        if ((int) $current['annee_scolaire_id'] !== $anneeId && (int) $current['evaluations'] > 0) {
            throw new \RuntimeException('L’année ne peut pas être changée : cette classe possède déjà des évaluations. Créez une nouvelle classe pour préserver l’historique.');
        }
        $this->db->runQuery('UPDATE classes SET annee_scolaire_id = ?, nom = ?, niveau = ? WHERE id = ?', [$anneeId, $nom, $niveau, $id]);
    }

    public function deleteClasseIfUnused(int $id, ?int $actorUserId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $dependencies = $this->db->fetchRow(
                'SELECT (SELECT COUNT(*) FROM inscriptions WHERE classe_id = ?) +
                        (SELECT COUNT(*) FROM enseignements WHERE classe_id = ?) +
                        (SELECT COUNT(*) FROM matieres WHERE classe_id = ?) AS total', [$id, $id, $id]
            );
            if ($dependencies !== null && (int) $dependencies['total'] > 0) {
                $this->db->rollBack();
                return false;
            }
            $deleted = $this->db->runQuery('DELETE FROM classes WHERE id = ?', [$id])->rowCount() === 1;
            if (!$deleted) {
                $this->db->rollBack();
                return false;
            }
            (new AuditLogModel($this->db))->record('PERMANENT_DELETE', $actorUserId, null, 'classe', $id);
            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function createMatiere(string $code, string $nom, int $classeId, ?string $description): void
    {
        $this->db->runQuery('INSERT INTO matieres (code, nom, classe_id, description) VALUES (?, ?, ?, ?)', [$code, $nom, $classeId, $description]);
    }

    public function updateMatiere(int $id, string $code, string $nom, int $classeId, ?string $description): void
    {
        $current = $this->db->fetchRow('SELECT classe_id FROM matieres WHERE id = ? AND supprime_le IS NULL', [$id]);
        if ($current === null) {
            throw new \RuntimeException('Matière introuvable.');
        }
        if ((int) $current['classe_id'] !== $classeId) {
            $used = $this->db->fetchRow('SELECT id FROM enseignements WHERE matiere_id = ?', [$id]);
            if ($used !== null) {
                throw new \RuntimeException('Cette matière est déjà utilisée dans un enseignement ; créez une matière distincte pour l’autre classe afin de conserver son historique.');
            }
        }
        $this->db->runQuery('UPDATE matieres SET code = ?, nom = ?, classe_id = ?, description = ? WHERE id = ? AND supprime_le IS NULL', [$code, $nom, $classeId, $description, $id]);
    }

    public function archiveMatiere(int $id, ?int $actorUserId = null): void
    {
        $this->db->beginTransaction();
        try {
            $updated = $this->db->runQuery(
                "UPDATE matieres SET supprime_le = datetime('now') WHERE id = ? AND supprime_le IS NULL",
                [$id]
            )->rowCount() === 1;
            if ($updated) {
                (new AuditLogModel($this->db))->record('SOFT_DELETE', $actorUserId, null, 'matiere', $id);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /** @return array{email:string,token:string}|null Pending email change and raw verification token. */
    public function updateEleve(int $id, string $email, string $nom, string $prenom, ?string $dateNaissance, ?string $sexe, ?string $telephone, ?string $adresse, int $classeId): ?array
    {
        $this->db->beginTransaction();
        try {
            $row = $this->db->fetchRow(
                'SELECT e.utilisateur_id, u.email, j.email_a_verifier FROM eleves e
                 JOIN utilisateurs u ON u.id = e.utilisateur_id
                 LEFT JOIN jetons_verification_email j ON j.utilisateur_id = u.id
                 WHERE e.id = ? AND e.supprime_le IS NULL',
                [$id]
            );
            if ($row === null) {
                throw new \RuntimeException('Élève introuvable.');
            }
            if ($classeId > 0 && $this->db->fetchRow('SELECT id FROM classes WHERE id = ?', [$classeId]) === null) {
                throw new \RuntimeException('Classe introuvable.');
            }
            $emailChange = null;
            if (strcasecmp((string) $row['email'], $email) !== 0) {
                if ($this->db->fetchRow('SELECT id FROM utilisateurs WHERE email = ? AND id <> ?', [$email, (int) $row['utilisateur_id']]) !== null) {
                    throw new \RuntimeException('Cette adresse e-mail est déjà utilisée.');
                }
                if ($this->db->fetchRow('SELECT utilisateur_id FROM jetons_verification_email WHERE email_a_verifier = ? AND utilisateur_id <> ?', [$email, (int) $row['utilisateur_id']]) !== null) {
                    throw new \RuntimeException('Cette adresse e-mail est déjà en attente de vérification.');
                }

                $token = bin2hex(random_bytes(32));
                $this->db->runQuery(
                    'DELETE FROM jetons_verification_email WHERE utilisateur_id = ?', [(int) $row['utilisateur_id']]
                );
                $this->db->runQuery(
                    'INSERT INTO jetons_verification_email (utilisateur_id, email_a_verifier, jeton_hash, expire_le)
                     VALUES (?, ?, ?, ?)',
                    [(int) $row['utilisateur_id'], $email, hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 86400)]
                );
                $emailChange = ['email' => $email, 'token' => $token];
            } elseif (
                !empty($row['email_a_verifier'])
                && strcasecmp((string) $row['email_a_verifier'], (string) $row['email']) !== 0
            ) {
                // Reverting the form to the current address cancels a pending change.
                $this->db->runQuery(
                    'DELETE FROM jetons_verification_email WHERE utilisateur_id = ?',
                    [(int) $row['utilisateur_id']]
                );
            }
            $this->db->runQuery(
                'UPDATE eleves SET nom = ?, prenom = ?, date_naissance = ?, sexe = ?, telephone = ?, adresse = ? WHERE id = ?',
                [$nom, $prenom, $dateNaissance, $sexe, $telephone, $adresse, $id]
            );
            $currentClass = $this->db->fetchRow(
                "SELECT i.id, i.classe_id FROM inscriptions i WHERE i.eleve_id = ? AND i.statut IN ('inscrit','redoublant')
                 AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)
                 ORDER BY i.date_inscription DESC, i.id DESC",
                [$id]
            );
            if ((int) ($currentClass['classe_id'] ?? 0) !== $classeId) {
                $activeInscriptions = $this->db->fetchAll(
                    "SELECT i.id FROM inscriptions i WHERE i.eleve_id = ? AND i.statut IN ('inscrit','redoublant')
                     AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)", [$id]
                );
                foreach ($activeInscriptions as $active) {
                    $this->db->runQuery('INSERT INTO inscriptions_transferts (inscription_id) VALUES (?)', [(int) $active['id']]);
                }
                if ($classeId > 0) {
                    $previous = $this->db->fetchRow('SELECT id FROM inscriptions WHERE eleve_id = ? AND classe_id = ?', [$id, $classeId]);
                    if ($previous === null) {
                        $this->db->runQuery('INSERT INTO inscriptions (eleve_id, classe_id, statut) VALUES (?, ?, ?)', [$id, $classeId, 'inscrit']);
                    } else {
                        $previousId = (int) $previous['id'];
                        $this->db->runQuery("UPDATE inscriptions_transferts SET retour_le = datetime('now') WHERE inscription_id = ? AND retour_le IS NULL", [$previousId]);
                        $this->db->runQuery("UPDATE inscriptions SET statut = 'inscrit', date_inscription = date('now') WHERE id = ?", [$previousId]);
                    }
                }
            }
            $this->db->commit();
            return $emailChange;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
