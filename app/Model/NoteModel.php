<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * Détail des notes présenté dans le tableau de bord.
 *
 * @property int         $note_id
 * @property int         $inscription_id
 * @property int         $eleve_id
 * @property string      $matricule
 * @property string      $eleve
 * @property int         $classe_id
 * @property string      $classe
 * @property int         $enseignement_id
 * @property string      $matiere
 * @property float       $coef_matiere
 * @property int         $evaluation_id
 * @property string      $evaluation
 * @property int         $periode_id
 * @property float       $coef_evaluation
 * @property string      $date_evaluation
 * @property float       $bareme
 * @property float|null  $valeur
 * @property int         $absent
 * @property float|null  $note_sur_20
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class NoteModel extends ActiveRecord
{
    /** @var array<string, array<int, string>> */
    public const STATUS_TRANSITIONS = [
        'Non noté' => ['Noté', 'Absent'],
        'Noté' => ['Non noté', 'Absent'],
        'Absent' => ['Non noté', 'Noté'],
    ];

    private SimplePdo $db;

    /**
     * @param SimplePdo $databaseConnection Database connection
     */
    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'v_notes_detail');
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getDetailsForEleve(int $eleveId): array
    {
        return $this->db->fetchAll(
            "SELECT i.id AS inscription_id, e.id AS eleve_id,
                    e.nom || ' ' || e.prenom AS eleve, c.id AS classe_id,
                    c.nom || ' (' || a.libelle || ')' AS classe,
                    m.id AS matiere_id, m.nom AS matiere,
                    ev.id AS evaluation_id, COALESCE(ev.titre, 'Aucune évaluation') AS evaluation,
                    ev.date_evaluation, ev.bareme, n.id AS note_id, n.valeur,
                    COALESCE(n.absent, 0) AS absent,
                    COALESCE(ens.coefficient, 1) AS coef_matiere,
                    COALESCE(ev.coefficient, 1) AS coef_evaluation,
                    CASE WHEN n.valeur IS NULL OR ev.bareme IS NULL THEN NULL
                         ELSE ROUND(n.valeur * 20.0 / ev.bareme, 2) END AS note_sur_20
             FROM inscriptions i
             JOIN eleves e ON e.id = i.eleve_id AND e.supprime_le IS NULL
             JOIN classes c ON c.id = i.classe_id
             JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
             JOIN matieres m ON m.classe_id = c.id
             LEFT JOIN enseignements ens ON ens.matiere_id = m.id AND ens.classe_id = c.id
             LEFT JOIN evaluations ev ON ev.enseignement_id = ens.id AND ev.supprime_le IS NULL
             LEFT JOIN notes n ON n.evaluation_id = ev.id AND n.inscription_id = i.id
             WHERE i.eleve_id = ?
             ORDER BY i.date_inscription DESC, i.id DESC, m.nom, ev.date_evaluation DESC, ev.id",
            [$eleveId]
        );
    }

    public function getEleveName(int $eleveId): ?string
    {
        $row = $this->db->fetchRow('SELECT prenom, nom FROM eleves WHERE id = ?', [$eleveId]);
        return $row === null ? null : trim((string) $row['prenom'] . ' ' . (string) $row['nom']);
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getHistoryForEleve(int $eleveId): array
    {
        return $this->db->fetchAll(
            "SELECT h.id, h.action, h.ancienne_valeur, h.nouvelle_valeur,
                    h.ancien_statut, h.nouveau_statut, h.modifie_le,
                    COALESCE(u.email, 'Système') AS utilisateur,
                    ev.titre AS evaluation, m.nom AS matiere
             FROM historique_notes h
             JOIN notes n ON n.id = h.note_id
             JOIN inscriptions i ON i.id = n.inscription_id
             JOIN evaluations ev ON ev.id = n.evaluation_id
             JOIN enseignements ens ON ens.id = ev.enseignement_id
             JOIN matieres m ON m.id = ens.matiere_id
             LEFT JOIN utilisateurs u ON u.id = h.modifie_par
             WHERE i.eleve_id = ?
             ORDER BY h.modifie_le ASC, h.id ASC",
            [$eleveId]
        );
    }

    public function getEleveIdForTarget(int $evaluationId, int $inscriptionId): ?int
    {
        $row = $this->db->fetchRow(
            'SELECT i.eleve_id FROM evaluations ev
             JOIN enseignements ens ON ens.id = ev.enseignement_id
             JOIN inscriptions i ON i.id = ? AND i.classe_id = ens.classe_id
             WHERE ev.id = ? AND ev.supprime_le IS NULL',
            [$inscriptionId, $evaluationId]
        );

        return $row === null ? null : (int) $row['eleve_id'];
    }

    public function changeStatus(int $evaluationId, int $inscriptionId, string $newStatus, ?float $value, int $actorId): void
    {
        $target = $this->db->fetchRow(
            'SELECT ev.bareme FROM evaluations ev
             JOIN enseignements ens ON ens.id = ev.enseignement_id
             JOIN inscriptions i ON i.id = ? AND i.classe_id = ens.classe_id
             WHERE ev.id = ? AND ev.supprime_le IS NULL',
            [$inscriptionId, $evaluationId]
        );
        if ($target === null) {
            throw new \RuntimeException('Évaluation ou inscription introuvable.');
        }

        $note = $this->db->fetchRow(
            'SELECT id, valeur, absent FROM notes WHERE evaluation_id = ? AND inscription_id = ?',
            [$evaluationId, $inscriptionId]
        );
        $currentStatus = $note === null
            ? 'Non noté'
            : ((int) $note['absent'] === 1 ? 'Absent' : ($note['valeur'] === null ? 'Non noté' : 'Noté'));
        if (!in_array($newStatus, self::STATUS_TRANSITIONS[$currentStatus] ?? [], true)) {
            throw new \RuntimeException('Cette transition de statut n’est pas autorisée.');
        }
        if ($newStatus === 'Noté' && ($value === null || $value < 0 || $value > (float) $target['bareme'])) {
            throw new \RuntimeException('La note doit être comprise entre 0 et le barème de l’évaluation.');
        }

        $grade = $newStatus === 'Noté' ? $value : null;
        $absent = $newStatus === 'Absent' ? 1 : 0;
        $this->db->beginTransaction();
        try {
            if ($note === null) {
                $this->db->runQuery(
                    'INSERT INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par, modifie_par)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$evaluationId, $inscriptionId, $grade, $absent, $actorId, $actorId]
                );
            } else {
                $this->db->runQuery(
                    'UPDATE notes SET valeur = ?, absent = ?, modifie_par = ? WHERE id = ?',
                    [$grade, $absent, $actorId, (int) $note['id']]
                );
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
