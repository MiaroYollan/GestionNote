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
}
