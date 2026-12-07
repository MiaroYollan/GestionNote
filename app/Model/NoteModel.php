<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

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
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'v_notes_detail');
    }
}
