<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * Données des élèves et de leurs notes pour le tableau de bord.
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
 * @property bool        $absent
 * @property float|null  $note_sur_20
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class DashboardModel extends ActiveRecord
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
    public function getAllMoyennes(int $limit = 10, int $offset = 0): array
    {
        // Ces entiers sont bornés/castés avant d'être ajoutés à la clause LIMIT.
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        return $this->db->fetchAll(
            'SELECT eleve_id, eleve, classe, matricule, AVG(note_sur_20) AS moyenne
             FROM v_notes_detail
             WHERE absent = 0 AND note_sur_20 IS NOT NULL
             GROUP BY eleve_id, eleve, classe, matricule
             ORDER BY matricule ASC
             LIMIT ' . $limit . ' OFFSET ' . $offset
        );
    }

    public function getTotalMoyennes(): int
    {
        $result = $this->db->fetchRow(
            'SELECT COUNT(DISTINCT eleve_id) AS total
             FROM v_notes_detail
             WHERE absent = 0 AND note_sur_20 IS NOT NULL'
        );

        return $result === null ? 0 : (int) $result['total'];
    }
    public function getMoyenneEleve(int $eleve_id): ?float
    {
        $result = $this->db->fetchRow(
            'SELECT AVG(note_sur_20) AS moyenne FROM v_notes_detail WHERE eleve_id = ? AND absent = 0',
            [$eleve_id]
        );

        if ($result === null || $result['moyenne'] === null) {
            return null;
        }

        return (float) $result['moyenne'];
    }
}
