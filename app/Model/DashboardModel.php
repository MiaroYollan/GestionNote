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
    public const LOW_AVERAGE_THRESHOLD = 10.0;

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
    public function getClasses(): array
    {
        return $this->db->fetchAll(
            "SELECT c.id, c.nom || ' (' || a.libelle || ')' AS libelle
             FROM classes c JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
             ORDER BY a.date_debut DESC, c.nom"
        );
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getAllMoyennes(int $limit = 10, int $offset = 0, ?int $classeId = null, string $query = '', string $sort = 'matricule', string $direction = 'asc'): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $conditions = [];
        $params = $classeId !== null ? [$classeId] : [];
        if ($classeId !== null) $conditions[] = 'classe_id = ?';
        if ($query !== '') { $conditions[] = '(eleve LIKE ? OR matricule LIKE ? OR classe LIKE ?)'; array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%'); }
        $classFilter = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $sortColumns = ['eleve' => 'eleve', 'matricule' => 'matricule', 'classe' => 'classe', 'moyenne' => 'moyenne'];
        $sortColumn = $sortColumns[$sort] ?? 'matricule';
        $sortDirection = $direction === 'desc' ? 'DESC' : 'ASC';

        return $this->db->fetchAll(
            $this->currentAverageSql() .
            ' SELECT eleve_id, eleve, classe_id, classe, matricule, moyenne FROM moyennes' . $classFilter .
            ' ORDER BY ' . $sortColumn . ' ' . $sortDirection . ', eleve_id ASC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    public function getTotalMoyennes(?int $classeId = null, string $query = ''): int
    {
        $conditions = [];
        $params = $classeId !== null ? [$classeId] : [];
        if ($classeId !== null) $conditions[] = 'classe_id = ?';
        if ($query !== '') { $conditions[] = '(eleve LIKE ? OR matricule LIKE ? OR classe LIKE ?)'; array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%'); }
        $classFilter = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $result = $this->db->fetchRow(
            $this->currentAverageSql() . ' SELECT COUNT(*) AS total FROM moyennes' . $classFilter,
            $params
        );

        return $result === null ? 0 : (int) $result['total'];
    }

    /**
     * @param array<int, int>|null $classeIds Null means all classes; an empty list means no classes.
     */
    public function getLowAverageCount(?array $classeIds = null): int
    {
        $conditions = ['moyenne < ?', 'notes_count > 0'];
        $params = [self::LOW_AVERAGE_THRESHOLD];
        if ($classeIds !== null) {
            if ($classeIds === []) {
                $conditions[] = '1 = 0';
            } else {
                $conditions[] = 'classe_id IN (' . implode(',', array_fill(0, count($classeIds), '?')) . ')';
                foreach ($classeIds as $classeId) {
                    $params[] = $classeId;
                }
            }
        }

        $result = $this->db->fetchRow(
            $this->currentAverageSql() . ' SELECT COUNT(*) AS total FROM moyennes WHERE ' . implode(' AND ', $conditions),
            $params
        );

        return $result === null ? 0 : (int) $result['total'];
    }

    /**
     * @param array<int, int>|null $classeIds Null means all classes; an empty list means no classes.
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function getLowAverageStudents(?array $classeIds, int $limit = 10, int $offset = 0): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $conditions = ['moyenne < ?', 'notes_count > 0'];
        $params = [self::LOW_AVERAGE_THRESHOLD];
        if ($classeIds !== null) {
            if ($classeIds === []) {
                $conditions[] = '1 = 0';
            } else {
                $conditions[] = 'classe_id IN (' . implode(',', array_fill(0, count($classeIds), '?')) . ')';
                foreach ($classeIds as $classeId) {
                    $params[] = $classeId;
                }
            }
        }

        return $this->db->fetchAll(
            $this->currentAverageSql()
            . ' SELECT eleve_id, eleve, classe_id, classe, matricule, moyenne FROM moyennes WHERE '
            . implode(' AND ', $conditions)
            . ' ORDER BY moyenne ASC, eleve ASC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    /**
     * @param array<int, int>|null $classeIds Null means all classes; an empty list means no classes.
     */
    public function getOverdueEvaluationCount(?array $classeIds = null): int
    {
        [$sql, $params] = $this->overdueEvaluationsSql($classeIds);
        $result = $this->db->fetchRow($sql . ' SELECT COUNT(*) AS total FROM overdue_evaluations', $params);

        return $result === null ? 0 : (int) $result['total'];
    }

    /**
     * @param array<int, int>|null $classeIds Null means all classes; an empty list means no classes.
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function getOverdueEvaluations(?array $classeIds, int $limit = 10, int $offset = 0): array
    {
        [$sql, $params] = $this->overdueEvaluationsSql($classeIds);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        return $this->db->fetchAll(
            $sql . ' SELECT * FROM overdue_evaluations ORDER BY date_evaluation DESC, evaluation_id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    /**
     * @param array<int, int>|null $classeIds Null means all classes; an empty list means no classes.
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function getOverdueEvaluationStudents(int $evaluationId, ?array $classeIds): array
    {
        $params = [$evaluationId];
        $classFilter = '';
        if ($classeIds !== null) {
            if ($classeIds === []) {
                $classFilter = ' AND 1 = 0';
            } else {
                $classFilter = ' AND ens.classe_id IN (' . implode(',', array_fill(0, count($classeIds), '?')) . ')';
                foreach ($classeIds as $classeId) {
                    $params[] = $classeId;
                }
            }
        }

        return $this->db->fetchAll(
            "SELECT ev.id AS evaluation_id, ev.titre AS evaluation, ev.date_evaluation,
                    ens.id AS enseignement_id, ens.classe_id,
                    m.nom AS matiere, c.nom || ' (' || a.libelle || ')' AS classe,
                    el.id AS eleve_id, el.nom || ' ' || el.prenom AS eleve, el.matricule
             FROM evaluations ev
             JOIN enseignements ens ON ens.id = ev.enseignement_id
             JOIN matieres m ON m.id = ens.matiere_id
             JOIN classes c ON c.id = ens.classe_id
             JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
             JOIN inscriptions i ON i.classe_id = ens.classe_id AND i.statut IN ('inscrit', 'redoublant')
             JOIN eleves el ON el.id = i.eleve_id AND el.supprime_le IS NULL
             LEFT JOIN inscriptions_transferts t ON t.inscription_id = i.id AND t.retour_le IS NULL
             LEFT JOIN notes n ON n.evaluation_id = ev.id AND n.inscription_id = i.id
             WHERE ev.id = ? AND ev.supprime_le IS NULL
               AND date(ev.date_evaluation) < date('now')
               AND t.id IS NULL
               AND (n.id IS NULL OR (n.valeur IS NULL AND n.absent = 0)){$classFilter}
             ORDER BY el.nom, el.prenom",
            $params
        );
    }

    /**
     * @param array<int, int>|null $classeIds Null means all classes; an empty list means no classes.
     * @return array{0: string, 1: array<int, int>}
     */
    private function overdueEvaluationsSql(?array $classeIds): array
    {
        $params = [];
        $classFilter = '';
        if ($classeIds !== null) {
            if ($classeIds === []) {
                $classFilter = ' AND 1 = 0';
            } else {
                $classFilter = ' AND ens.classe_id IN (' . implode(',', array_fill(0, count($classeIds), '?')) . ')';
                foreach ($classeIds as $classeId) {
                    $params[] = $classeId;
                }
            }
        }

        return [
            "WITH overdue_evaluations AS (
                SELECT ev.id AS evaluation_id, ev.titre AS evaluation, ev.date_evaluation,
                       ens.id AS enseignement_id, ens.classe_id,
                       m.nom AS matiere, c.nom || ' (' || a.libelle || ')' AS classe,
                       COUNT(i.id) AS notes_manquantes
                FROM evaluations ev
                JOIN enseignements ens ON ens.id = ev.enseignement_id
                JOIN matieres m ON m.id = ens.matiere_id
                JOIN classes c ON c.id = ens.classe_id
                JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
                JOIN inscriptions i ON i.classe_id = ens.classe_id AND i.statut IN ('inscrit', 'redoublant')
                JOIN eleves el ON el.id = i.eleve_id AND el.supprime_le IS NULL
                LEFT JOIN inscriptions_transferts t ON t.inscription_id = i.id AND t.retour_le IS NULL
                LEFT JOIN notes n ON n.evaluation_id = ev.id AND n.inscription_id = i.id
                WHERE ev.supprime_le IS NULL
                  AND date(ev.date_evaluation) < date('now')
                  AND t.id IS NULL
                  AND (n.id IS NULL OR (n.valeur IS NULL AND n.absent = 0)){$classFilter}
                GROUP BY ev.id, ev.titre, ev.date_evaluation, ens.id, ens.classe_id, m.nom, c.nom, a.libelle
             )",
            $params,
        ];
    }

    /** @return array<int, \flight\util\Collection|array<string, mixed>> */
    public function getMoyennesEleve(int $eleveId): array
    {
        return $this->db->fetchAll(
            "WITH inscription_courante AS (
                SELECT i.id FROM inscriptions i
                WHERE i.eleve_id = ? AND i.statut IN ('inscrit','redoublant')
                  AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)
                ORDER BY i.date_inscription DESC, i.id DESC LIMIT 1
             )
             SELECT m.nom AS matiere,
                    COALESCE(ROUND(SUM(v.note_sur_20 * v.coef_evaluation) / NULLIF(SUM(v.coef_evaluation), 0), 2), 0) AS moyenne_matiere
             FROM inscription_courante ic
             JOIN inscriptions i ON i.id = ic.id
             JOIN matieres m ON m.classe_id = i.classe_id AND m.supprime_le IS NULL
             LEFT JOIN enseignements ens ON ens.matiere_id = m.id AND ens.classe_id = i.classe_id
             LEFT JOIN v_notes_detail v ON v.inscription_id = i.id AND v.enseignement_id = ens.id
                  AND v.absent = 0 AND v.note_sur_20 IS NOT NULL
             GROUP BY m.id, m.nom, ens.coefficient
             ORDER BY m.nom",
            [$eleveId]
        );
    }

    /** @return \flight\util\Collection|array<string, mixed>|null */
    public function getMoyenneGeneraleEleve(int $eleveId)
    {
        return $this->db->fetchRow(
            $this->currentAverageSql() .
            ', classement AS (
                SELECT eleve_id, classe, moyenne,
                       RANK() OVER (PARTITION BY classe_id ORDER BY moyenne DESC) AS rang
                FROM moyennes
             )
             SELECT classe, moyenne AS moyenne_generale, rang FROM classement WHERE eleve_id = ? LIMIT 1',
            [$eleveId]
        );
    }

    private function currentAverageSql(): string
    {
        return "WITH roster AS (
                    SELECT i.id AS inscription_id, e.id AS eleve_id,
                           e.nom || ' ' || e.prenom AS eleve, e.matricule,
                           c.id AS classe_id, c.nom || ' (' || a.libelle || ')' AS classe
                    FROM inscriptions i
                    JOIN eleves e ON e.id = i.eleve_id AND e.supprime_le IS NULL
                    JOIN classes c ON c.id = i.classe_id
                    JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
                    WHERE i.statut IN ('inscrit','redoublant')
                      AND NOT EXISTS (SELECT 1 FROM inscriptions_transferts t WHERE t.inscription_id = i.id AND t.retour_le IS NULL)
                ), matiere_moyennes AS (
                    SELECT r.inscription_id, COALESCE(ens.coefficient, 1) AS coefficient_matiere,
                           COALESCE(ROUND(SUM(v.note_sur_20 * v.coef_evaluation) / NULLIF(SUM(v.coef_evaluation), 0), 2), 0) AS moyenne_matiere,
                           COUNT(v.note_sur_20) AS notes_count
                    FROM roster r
                    JOIN matieres m ON m.classe_id = r.classe_id AND m.supprime_le IS NULL
                    LEFT JOIN enseignements ens ON ens.matiere_id = m.id AND ens.classe_id = r.classe_id
                    LEFT JOIN v_notes_detail v ON v.inscription_id = r.inscription_id AND v.enseignement_id = ens.id
                         AND v.absent = 0 AND v.note_sur_20 IS NOT NULL
                    GROUP BY r.inscription_id, m.id, ens.coefficient
                ), moyennes AS (
                    SELECT r.eleve_id, r.eleve, r.matricule, r.classe_id, r.classe,
                           COALESCE(ROUND(SUM(mm.moyenne_matiere * mm.coefficient_matiere) /
                               NULLIF(SUM(mm.coefficient_matiere), 0), 2), 0) AS moyenne,
                           COALESCE(SUM(mm.notes_count), 0) AS notes_count
                    FROM roster r LEFT JOIN matiere_moyennes mm ON mm.inscription_id = r.inscription_id
                    GROUP BY r.inscription_id, r.eleve_id, r.eleve, r.matricule, r.classe_id, r.classe
                )";
    }
}
