<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * Classes et indicateurs de classe pour l'espace professeur.
 *
 * Les moyennes sont calculées comme dans les vues SQL du schéma :
 * moyenne d'une matière = moyenne des notes sur 20 pondérée par le coefficient
 * de l'évaluation ; moyenne sur plusieurs matières = moyenne des matières
 * pondérée par le coefficient de l'enseignement. Les absences ne comptent pas.
 *
 * @property int         $id
 * @property int         $annee_scolaire_id
 * @property string      $nom
 * @property string|null $niveau
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class ClasseModel extends ActiveRecord
{
    public const SORTS = ['nom', 'nom_desc', 'matricule', 'moyenne_desc', 'moyenne_asc'];
    public const RESULTS = ['reussite', 'echec', 'sans_note'];

    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'classes');
    }

    /** @return array<string, mixed>|null */
    public function header(int $classeId): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT c.id, c.nom, c.niveau, a.libelle AS annee
             FROM classes c
             JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
             WHERE c.id = ?',
            [$classeId]
        );

        return $row === null ? null : $row->getData();
    }

    /**
     * Enseignements visibles dans la classe : ceux du professeur, ou tous si $profId est null (admin).
     *
     * @return array<int, array<string, mixed>>
     */
    public function enseignements(int $classeId, ?int $profId): array
    {
        $sql = 'SELECT e.id, m.nom AS matiere, e.coefficient,
                       p.nom || \' \' || p.prenom AS professeur
                FROM enseignements e
                JOIN matieres m ON m.id = e.matiere_id
                JOIN professeurs p ON p.id = e.professeur_id
                WHERE e.classe_id = ?';
        $params = [$classeId];
        if ($profId !== null) {
            $sql .= ' AND e.professeur_id = ?';
            $params[] = $profId;
        }

        return $this->rows($sql . ' ORDER BY m.nom', $params);
    }

    /** @return array<int, array<string, mixed>> */
    public function periodes(int $classeId): array
    {
        return $this->rows(
            'SELECT p.id, p.libelle
             FROM periodes p
             JOIN classes c ON c.annee_scolaire_id = p.annee_scolaire_id
             WHERE c.id = ?
             ORDER BY p.date_debut',
            [$classeId]
        );
    }

    /**
     * Une carte par classe : effectif, matières, évaluations et moyenne des notes.
     *
     * @param array<int, int> $classeIds
     * @return array<int, array<string, mixed>>
     */
    public function summaries(array $classeIds, ?int $profId): array
    {
        if ($classeIds === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($classeIds), '?'));
        $profFilter = $profId === null ? '' : ' AND e.professeur_id = ?';
        $profParams = $profId === null ? [] : [$profId];

        return $this->rows(
            "SELECT c.id, c.nom, c.niveau,
                    (SELECT COUNT(*)
                     FROM inscriptions i
                     JOIN eleves el ON el.id = i.eleve_id AND el.supprime_le IS NULL
                     WHERE i.classe_id = c.id AND i.statut IN ('inscrit', 'redoublant')) AS effectif,
                    (SELECT GROUP_CONCAT(m.nom, ', ')
                     FROM enseignements e
                     JOIN matieres m ON m.id = e.matiere_id
                     WHERE e.classe_id = c.id{$profFilter}) AS matieres,
                    (SELECT COUNT(*)
                     FROM evaluations ev
                     JOIN enseignements e ON e.id = ev.enseignement_id
                     WHERE e.classe_id = c.id AND ev.supprime_le IS NULL{$profFilter}) AS evaluations,
                    (SELECT ROUND(AVG(n.note_sur_20), 2)
                     FROM v_notes_detail n
                     JOIN enseignements e ON e.id = n.enseignement_id
                     WHERE n.classe_id = c.id AND n.note_sur_20 IS NOT NULL{$profFilter}) AS moyenne
             FROM classes c
             WHERE c.id IN ({$in})
             ORDER BY c.nom",
            array_merge($profParams, $profParams, $profParams, $classeIds)
        );
    }

    /**
     * Élèves actifs d'une classe, filtrés, triés et paginés côté serveur.
     *
     * @param array<int, int> $enseignementIds matières prises en compte pour la moyenne
     * @param array{q: string, sexe: string, statut: string, resultat: string, tri: string, periode: int|null} $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function students(int $classeId, array $enseignementIds, array $filters, int $page, int $perPage): array
    {
        [$with, $withParams] = $this->averagesCte($classeId, $enseignementIds, $filters['periode']);

        $where = " FROM inscriptions i
                   JOIN eleves el ON el.id = i.eleve_id AND el.supprime_le IS NULL
                   LEFT JOIN moyennes mo ON mo.inscription_id = i.id
                   LEFT JOIN absences ab ON ab.inscription_id = i.id
                   WHERE i.classe_id = ? AND i.statut IN ('inscrit', 'redoublant')";
        $params = array_merge($withParams, [$classeId]);

        if ($filters['q'] !== '') {
            $where .= ' AND (el.nom LIKE ? OR el.prenom LIKE ? OR el.matricule LIKE ?
                             OR el.prenom || \' \' || el.nom LIKE ? OR el.nom || \' \' || el.prenom LIKE ?)';
            $term = '%' . $filters['q'] . '%';
            array_push($params, $term, $term, $term, $term, $term);
        }
        if ($filters['sexe'] !== '') {
            $where .= ' AND el.sexe = ?';
            $params[] = $filters['sexe'];
        }
        if ($filters['statut'] !== '') {
            $where .= ' AND i.statut = ?';
            $params[] = $filters['statut'];
        }
        if ($filters['resultat'] === 'reussite') {
            $where .= ' AND mo.moyenne >= 10';
        } elseif ($filters['resultat'] === 'echec') {
            $where .= ' AND mo.moyenne < 10';
        } elseif ($filters['resultat'] === 'sans_note') {
            $where .= ' AND mo.moyenne IS NULL';
        }

        $count = $this->db->fetchRow($with . ' SELECT COUNT(*) AS total' . $where, $params);
        $total = $count === null ? 0 : (int) $count['total'];

        $orders = [
            'nom' => 'el.nom, el.prenom',
            'nom_desc' => 'el.nom DESC, el.prenom DESC',
            'matricule' => 'el.matricule',
            'moyenne_desc' => 'mo.moyenne IS NULL, mo.moyenne DESC, el.nom, el.prenom',
            'moyenne_asc' => 'mo.moyenne IS NULL, mo.moyenne ASC, el.nom, el.prenom',
        ];
        $order = $orders[$filters['tri']] ?? $orders['nom'];
        $perPage = max(1, min(100, $perPage));
        $offset = max(0, ($page - 1) * $perPage);

        $rows = $this->rows(
            $with . ' SELECT el.id, el.matricule, el.nom, el.prenom, el.sexe, i.statut,
                             mo.moyenne, COALESCE(ab.absences, 0) AS absences' . $where
            . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Indicateurs de la classe pour les matières et la période choisies.
     *
     * @param array<int, int> $enseignementIds
     * @return array{effectif: int, notes: int, moyenne: float|null, min: float|null, max: float|null, reussite: float|null, absences: int}
     */
    public function stats(int $classeId, array $enseignementIds, ?int $periodeId): array
    {
        [$with, $withParams] = $this->averagesCte($classeId, $enseignementIds, $periodeId);
        $row = $this->db->fetchRow(
            $with . " SELECT COUNT(*) AS effectif,
                             COUNT(mo.moyenne) AS notes,
                             ROUND(AVG(mo.moyenne), 2) AS moyenne,
                             MIN(mo.moyenne) AS min,
                             MAX(mo.moyenne) AS max,
                             ROUND(100.0 * SUM(mo.moyenne >= 10) / COUNT(mo.moyenne), 1) AS reussite,
                             COALESCE(SUM(ab.absences), 0) AS absences
                      FROM inscriptions i
                      JOIN eleves el ON el.id = i.eleve_id AND el.supprime_le IS NULL
                      LEFT JOIN moyennes mo ON mo.inscription_id = i.id
                      LEFT JOIN absences ab ON ab.inscription_id = i.id
                      WHERE i.classe_id = ? AND i.statut IN ('inscrit', 'redoublant')",
            array_merge($withParams, [$classeId])
        );

        $float = static function ($value): ?float {
            return $value === null ? null : (float) $value;
        };

        return [
            'effectif' => (int) ($row['effectif'] ?? 0),
            'notes' => (int) ($row['notes'] ?? 0),
            'moyenne' => $float($row['moyenne'] ?? null),
            'min' => $float($row['min'] ?? null),
            'max' => $float($row['max'] ?? null),
            'reussite' => $float($row['reussite'] ?? null),
            'absences' => (int) ($row['absences'] ?? 0),
        ];
    }

    /**
     * Moyennes d'un élève par matière (lignes) et par période (colonnes), plus l'année.
     *
     * @return array<int, array<string, mixed>>
     */
    public function studentAverages(int $inscriptionId): array
    {
        return $this->rows(
            'SELECT enseignement_id, matiere, coef_matiere, periode_id,
                    ROUND(SUM(note_sur_20 * coef_evaluation) / SUM(coef_evaluation), 2) AS moyenne
             FROM v_notes_detail
             WHERE inscription_id = ? AND note_sur_20 IS NOT NULL
             GROUP BY enseignement_id, periode_id
             UNION ALL
             SELECT enseignement_id, matiere, coef_matiere, NULL,
                    ROUND(SUM(note_sur_20 * coef_evaluation) / SUM(coef_evaluation), 2)
             FROM v_notes_detail
             WHERE inscription_id = ? AND note_sur_20 IS NOT NULL
             GROUP BY enseignement_id
             ORDER BY matiere',
            [$inscriptionId, $inscriptionId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function studentNotes(int $inscriptionId, ?int $enseignementId, ?int $periodeId): array
    {
        $sql = 'SELECT n.matiere, n.evaluation, n.date_evaluation, n.valeur, n.bareme,
                       n.note_sur_20, n.absent, n.coef_evaluation, p.libelle AS periode,
                       t.libelle AS type
                FROM v_notes_detail n
                JOIN periodes p ON p.id = n.periode_id
                JOIN evaluations ev ON ev.id = n.evaluation_id
                JOIN types_evaluation t ON t.id = ev.type_id
                WHERE n.inscription_id = ?';
        $params = [$inscriptionId];
        if ($enseignementId !== null) {
            $sql .= ' AND n.enseignement_id = ?';
            $params[] = $enseignementId;
        }
        if ($periodeId !== null) {
            $sql .= ' AND n.periode_id = ?';
            $params[] = $periodeId;
        }

        return $this->rows($sql . ' ORDER BY n.date_evaluation DESC, n.matiere', $params);
    }

    /**
     * CTE « moyennes » (une ligne par inscription) et « absences ».
     *
     * @param array<int, int> $enseignementIds
     * @return array{0: string, 1: array<int, int>}
     */
    private function averagesCte(int $classeId, array $enseignementIds, ?int $periodeId): array
    {
        // Liste vide : « IN (0) » ne correspond à aucun enseignement.
        $ids = $enseignementIds === [] ? [0] : array_values($enseignementIds);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$classeId], $ids);
        $periodFilter = '';
        if ($periodeId !== null) {
            $periodFilter = ' AND periode_id = ?';
            $params[] = $periodeId;
        }

        $with = "WITH notes_f AS (
                    SELECT inscription_id, enseignement_id, coef_matiere, coef_evaluation, note_sur_20, absent
                    FROM v_notes_detail
                    WHERE classe_id = ? AND enseignement_id IN ({$in}){$periodFilter}
                 ),
                 par_matiere AS (
                    SELECT inscription_id, coef_matiere,
                           SUM(note_sur_20 * coef_evaluation) / SUM(coef_evaluation) AS moyenne
                    FROM notes_f
                    WHERE note_sur_20 IS NOT NULL
                    GROUP BY inscription_id, enseignement_id
                 ),
                 moyennes AS (
                    SELECT inscription_id,
                           ROUND(SUM(moyenne * coef_matiere) / SUM(coef_matiere), 2) AS moyenne
                    FROM par_matiere
                    GROUP BY inscription_id
                 ),
                 absences AS (
                    SELECT inscription_id, SUM(absent) AS absences
                    FROM notes_f
                    GROUP BY inscription_id
                 )";

        return [$with, $params];
    }

    /**
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    private function rows(string $sql, array $params = []): array
    {
        $rows = [];
        foreach ($this->db->fetchAll($sql, $params) as $row) {
            $rows[] = is_array($row) ? $row : $row->getData();
        }

        return $rows;
    }
}
