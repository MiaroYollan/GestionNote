DROP VIEW IF EXISTS v_stats_classe;
DROP VIEW IF EXISTS v_moyennes_generales;
DROP VIEW IF EXISTS v_moyennes_matiere;
CREATE VIEW v_moyennes_matiere AS
WITH cours AS (
    SELECT i.id AS inscription_id, i.eleve_id, i.classe_id, ens.id AS enseignement_id,
           m.nom AS matiere, COALESCE(ens.coefficient, 1) AS coef_matiere, p.id AS periode_id
    FROM inscriptions i
    JOIN classes c ON c.id = i.classe_id
    JOIN matieres m ON m.classe_id = c.id AND m.supprime_le IS NULL
    JOIN periodes p ON p.annee_scolaire_id = c.annee_scolaire_id
    LEFT JOIN enseignements ens ON ens.matiere_id = m.id AND ens.classe_id = c.id
), moyennes_notees AS (
    SELECT inscription_id, enseignement_id, periode_id,
           SUM(note_sur_20 * coef_evaluation) / NULLIF(SUM(coef_evaluation), 0) AS moyenne
    FROM v_notes_detail
    WHERE absent = 0 AND note_sur_20 IS NOT NULL
    GROUP BY inscription_id, enseignement_id, periode_id
)
SELECT cours.inscription_id, cours.eleve_id, cours.classe_id, cours.enseignement_id,
       cours.matiere, cours.coef_matiere, cours.periode_id,
       COALESCE(ROUND(moyennes_notees.moyenne, 2), 0) AS moyenne_matiere
FROM cours
LEFT JOIN moyennes_notees ON moyennes_notees.inscription_id = cours.inscription_id
    AND moyennes_notees.enseignement_id = cours.enseignement_id
    AND moyennes_notees.periode_id = cours.periode_id;
CREATE VIEW v_moyennes_generales AS
SELECT inscription_id, eleve_id, classe_id, periode_id,
       ROUND(SUM(moyenne_matiere * coef_matiere) / NULLIF(SUM(coef_matiere), 0), 2) AS moyenne_generale,
       RANK() OVER (PARTITION BY classe_id, periode_id
                    ORDER BY SUM(moyenne_matiere * coef_matiere) / NULLIF(SUM(coef_matiere), 0) DESC) AS rang
FROM v_moyennes_matiere
GROUP BY inscription_id, eleve_id, classe_id, periode_id;
CREATE VIEW v_stats_classe AS
SELECT c.id AS classe_id, c.nom AS classe, mg.periode_id,
       COUNT(*) AS nb_eleves_notes, ROUND(AVG(mg.moyenne_generale), 2) AS moyenne_classe,
       MAX(mg.moyenne_generale) AS meilleure_moyenne,
       MIN(mg.moyenne_generale) AS plus_faible_moyenne,
       ROUND(100.0 * SUM(mg.moyenne_generale >= 10) / COUNT(*), 1) AS taux_reussite_pct
FROM v_moyennes_generales mg JOIN classes c ON c.id = mg.classe_id
GROUP BY c.id, c.nom, mg.periode_id;
