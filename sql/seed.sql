-- Jeu de données de démonstration.
-- Jeu unifié : comptes, données pédagogiques, volume de test et exemples d'alertes.
-- Exécuter après le schéma, sur une base vide.
PRAGMA foreign_keys = ON;

INSERT INTO roles (nom) VALUES ('admin'), ('professeur'), ('eleve');
INSERT INTO types_evaluation (libelle) VALUES ('Devoir'), ('Examen'), ('TP'), ('Oral');

-- Hash de démonstration partagé par les comptes ci-dessous.
INSERT INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie) VALUES
 ('admin@ecole.mg',   '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy',  1, 1),
 ('prof.rakoto@ecole.mg',  '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy', 2, 1),
 ('prof.rabe@ecole.mg',    '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy', 2, 1),
 ('andry@ecole.mg',   '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy', 3, 1),
 ('miora@ecole.mg',   '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy', 3, 1),
 ('hery@ecole.mg',    '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy', 3, 1);

INSERT INTO professeurs (utilisateur_id, nom, prenom, specialite) VALUES
 (2, 'RAKOTO', 'Jean', 'Programmation'),
 (3, 'RABE',   'Lalao', 'Mathématiques');

INSERT INTO eleves (utilisateur_id, matricule, nom, prenom, date_naissance, sexe) VALUES
 (4, 'ETU001', 'ANDRIAMANANA', 'Andry', '2004-03-12', 'M'),
 (5, 'ETU002', 'RAZAFY',       'Miora', '2004-07-25', 'F'),
 (6, 'ETU003', 'RANDRIA',      'Hery',  '2003-11-02', 'M');

INSERT INTO annees_scolaires (libelle, date_debut, date_fin, courante)
 VALUES ('2025-2026', '2025-10-01', '2026-07-31', 1);
INSERT INTO periodes (annee_scolaire_id, libelle, date_debut, date_fin) VALUES
 (1, 'Semestre 1', '2025-10-01', '2026-02-28'),
 (1, 'Semestre 2', '2026-03-01', '2026-07-31');
INSERT INTO classes (annee_scolaire_id, nom, niveau) VALUES (1, 'L2 Informatique', 'L2');

INSERT INTO matieres (code, nom, classe_id) VALUES ('INFO201', 'Programmation web', 1), ('MATH201', 'Algèbre', 1);
INSERT INTO enseignements (professeur_id, matiere_id, classe_id, coefficient) VALUES
 (1, 1, 1, 3),
 (2, 2, 1, 2);
INSERT INTO inscriptions (eleve_id, classe_id) VALUES (1,1), (2,1), (3,1);

INSERT INTO evaluations (enseignement_id, periode_id, type_id, titre, date_evaluation, bareme, coefficient) VALUES
 (1, 1, 1, 'Devoir HTML/CSS',   '2025-11-10', 20, 1),
 (1, 1, 2, 'Examen JavaScript', '2026-01-15', 20, 2),
 (2, 1, 1, 'Devoir matrices',   '2025-11-20', 10, 1),
 (2, 1, 2, 'Examen final',      '2026-01-20', 20, 2);

INSERT INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par) VALUES
 (1,1,15,0,2),(1,2,17,0,2),(1,3,9,0,2),
 (2,1,13,0,2),(2,2,16,0,2),(2,3,8,0,2),
 (3,1,7,0,3), (3,2,9,0,3), (3,3,4,0,3),
 (4,1,12,0,3),(4,2,18,0,3),(4,3,NULL,1,3);
-- =====================================================================
--  DONNÉES COMPLÉMENTAIRES DE TEST (volumineuses), incluses dans ce seed
--
--    sqlite3 database/database.sqlite < sql/seed.sql
--
--  Contenu généré (environ) :
--    * 8 professeurs (dont RAKOTO et RABE de seed.sql)
--    * 6 classes, 14 matières, 30 enseignements
--    * ~200 élèves (comptes + inscriptions, ~10 % de redoublants, quelques abandons)
--    * 6 évaluations par enseignement (Devoir, TP, Examen × 2 semestres) => ~180 évaluations
--    * ~6 000 notes, ~3 % d'absences
--
--  Les notes sont DÉTERMINISTES (formules, pas de random()) : deux chargements
--  donnent les mêmes moyennes, ce qui permet de vérifier les calculs.
--
--  Mots de passe : aucun mot de passe n'est écrit ici. Les nouveaux comptes
--  reprennent le hash de prof.rakoto@ecole.mg : ils se connectent donc avec
--  le même mot de passe que ce compte de démonstration.
--
--  Le script est rejouable : les doublons (e-mail, matricule, classe, matière,
--  enseignement, inscription, évaluation, note) sont ignorés.
-- =====================================================================
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- ---------------------------------------------------------------------
-- 0. Références de base (au cas où seed.sql n'aurait pas été chargé)
-- ---------------------------------------------------------------------
INSERT OR IGNORE INTO roles (nom) VALUES ('admin'), ('professeur'), ('eleve');
INSERT OR IGNORE INTO types_evaluation (libelle) VALUES ('Devoir'), ('Examen'), ('TP'), ('Oral');
INSERT OR IGNORE INTO annees_scolaires (libelle, date_debut, date_fin, courante)
    SELECT '2025-2026', '2025-10-01', '2026-07-31', 1
    WHERE NOT EXISTS (SELECT 1 FROM annees_scolaires WHERE courante = 1);
INSERT OR IGNORE INTO periodes (annee_scolaire_id, libelle, date_debut, date_fin)
    SELECT id, 'Semestre 1', '2025-10-01', '2026-02-28' FROM annees_scolaires WHERE libelle = '2025-2026';
INSERT OR IGNORE INTO periodes (annee_scolaire_id, libelle, date_debut, date_fin)
    SELECT id, 'Semestre 2', '2026-03-01', '2026-07-31' FROM annees_scolaires WHERE libelle = '2025-2026';

-- Hash partagé par tous les nouveaux comptes (voir en-tête), aligné sur seed.sql.
CREATE TEMP TABLE t_hash AS
    SELECT COALESCE(
        (SELECT mot_de_passe_hash FROM utilisateurs WHERE email = 'prof.rakoto@ecole.mg'),
        '$2y$10$EvkeQl98k9zJ/5/sQpaIruww0MMahtCXa5wqG1oSDE7T3lB5uczKy'
    ) AS h;

-- ---------------------------------------------------------------------
-- 1. Tables de travail (supprimées à la fin)
-- ---------------------------------------------------------------------
CREATE TEMP TABLE t_profs (email TEXT PRIMARY KEY, nom TEXT, prenom TEXT, specialite TEXT);
INSERT INTO t_profs VALUES
 ('prof.rakoto@ecole.mg',      'RAKOTO',        'Jean',     'Programmation'),
 ('prof.rabe@ecole.mg',        'RABE',          'Lalao',    'Mathématiques'),
 ('prof.andrianina@ecole.mg',  'ANDRIANINA',    'Fara',     'Bases de données'),
 ('prof.rasoanaivo@ecole.mg',  'RASOANAIVO',    'Haingo',   'Réseaux'),
 ('prof.ravelojaona@ecole.mg', 'RAVELOJAONA',   'Tiana',    'Langues'),
 ('prof.rakotomalala@ecole.mg','RAKOTOMALALA',  'Nirina',   'Systèmes'),
 ('prof.razanadrakoto@ecole.mg','RAZANADRAKOTO','Vola',     'Statistiques'),
 ('prof.randrianarisoa@ecole.mg','RANDRIANARISOA','Mamy',   'Physique');

CREATE TEMP TABLE t_matieres (code TEXT PRIMARY KEY, nom TEXT);
INSERT INTO t_matieres VALUES
 ('INFO101', 'Algorithmique'),
 ('INFO102', 'Architecture des ordinateurs'),
 ('INFO201', 'Programmation web'),
 ('INFO202', 'Bases de données'),
 ('INFO203', 'Réseaux'),
 ('INFO301', 'Génie logiciel'),
 ('INFO302', 'Systèmes d''exploitation'),
 ('INFO401', 'Intelligence artificielle'),
 ('MATH101', 'Analyse'),
 ('MATH201', 'Algèbre'),
 ('MATH202', 'Probabilités'),
 ('MATH301', 'Statistiques'),
 ('PHYS101', 'Physique générale'),
 ('LANG101', 'Anglais');

-- k = index de la classe (sert à varier les noms et les niveaux)
CREATE TEMP TABLE t_classes (code TEXT PRIMARY KEY, k INTEGER, nom TEXT, niveau TEXT, effectif INTEGER, annee_naissance INTEGER);
INSERT INTO t_classes VALUES
 ('L1INFO', 1, 'L1 Informatique',  'L1', 45, 2006),
 ('L1MATH', 2, 'L1 Mathématiques', 'L1', 35, 2006),
 ('L2INFO', 3, 'L2 Informatique',  'L2', 35, 2005),
 ('L2MATH', 4, 'L2 Mathématiques', 'L2', 30, 2005),
 ('L3INFO', 5, 'L3 Informatique',  'L3', 30, 2004),
 ('M1INFO', 6, 'M1 Informatique',  'M1', 25, 2003);

CREATE TEMP TABLE t_ens (classe TEXT, matiere TEXT, prof TEXT, coef REAL, PRIMARY KEY (classe, matiere));
INSERT INTO t_ens VALUES
 -- L1 Informatique : RAKOTO + RABE
 ('L1INFO', 'INFO101', 'prof.rakoto@ecole.mg',          3),
 ('L1INFO', 'INFO102', 'prof.rakotomalala@ecole.mg',    2),
 ('L1INFO', 'MATH101', 'prof.rabe@ecole.mg',            3),
 ('L1INFO', 'PHYS101', 'prof.randrianarisoa@ecole.mg',  2),
 ('L1INFO', 'LANG101', 'prof.ravelojaona@ecole.mg',     1),
 -- L1 Mathématiques : RABE
 ('L1MATH', 'MATH101', 'prof.rabe@ecole.mg',            4),
 ('L1MATH', 'MATH201', 'prof.razanadrakoto@ecole.mg',   3),
 ('L1MATH', 'PHYS101', 'prof.randrianarisoa@ecole.mg',  2),
 ('L1MATH', 'INFO101', 'prof.andrianina@ecole.mg',      2),
 ('L1MATH', 'LANG101', 'prof.ravelojaona@ecole.mg',     1),
 -- L2 Informatique (classe de seed.sql) : RAKOTO + RABE
 ('L2INFO', 'INFO201', 'prof.rakoto@ecole.mg',          3),
 ('L2INFO', 'MATH201', 'prof.rabe@ecole.mg',            2),
 ('L2INFO', 'INFO202', 'prof.andrianina@ecole.mg',      3),
 ('L2INFO', 'INFO203', 'prof.rasoanaivo@ecole.mg',      2),
 ('L2INFO', 'LANG101', 'prof.ravelojaona@ecole.mg',     1),
 -- L2 Mathématiques : RABE
 ('L2MATH', 'MATH201', 'prof.rabe@ecole.mg',            4),
 ('L2MATH', 'MATH202', 'prof.razanadrakoto@ecole.mg',   3),
 ('L2MATH', 'MATH301', 'prof.razanadrakoto@ecole.mg',   2),
 ('L2MATH', 'INFO202', 'prof.andrianina@ecole.mg',      2),
 ('L2MATH', 'LANG101', 'prof.ravelojaona@ecole.mg',     1),
 -- L3 Informatique : RAKOTO
 ('L3INFO', 'INFO301', 'prof.rakoto@ecole.mg',          3),
 ('L3INFO', 'INFO302', 'prof.rakotomalala@ecole.mg',    3),
 ('L3INFO', 'INFO203', 'prof.rasoanaivo@ecole.mg',      2),
 ('L3INFO', 'MATH202', 'prof.razanadrakoto@ecole.mg',   2),
 ('L3INFO', 'LANG101', 'prof.ravelojaona@ecole.mg',     1),
 -- M1 Informatique : RAKOTO + RABE
 ('M1INFO', 'INFO401', 'prof.rakoto@ecole.mg',          4),
 ('M1INFO', 'MATH301', 'prof.rabe@ecole.mg',            2),
 ('M1INFO', 'INFO202', 'prof.andrianina@ecole.mg',      3),
 ('M1INFO', 'INFO302', 'prof.rakotomalala@ecole.mg',    2),
 ('M1INFO', 'LANG101', 'prof.ravelojaona@ecole.mg',     1);

CREATE TEMP TABLE t_noms (i INTEGER PRIMARY KEY, nom TEXT);
INSERT INTO t_noms (i, nom) VALUES
 (0,'RAKOTOARISOA'),(1,'RANDRIAMAMPIONONA'),(2,'RAZAFINDRAKOTO'),(3,'ANDRIAMAHEFA'),(4,'RAHARISON'),
 (5,'RAVELOSON'),(6,'RANAIVOSON'),(7,'RASOLOFONIRINA'),(8,'RAKOTONDRABE'),(9,'ANDRIANJAFY'),
 (10,'RAMANANTSOA'),(11,'RAJAONARISON'),(12,'RAZAFIMAHATRATRA'),(13,'RABEARIVELO'),(14,'RATSIMBAZAFY'),
 (15,'ANDRIANARIVO'),(16,'RAHERIMANDIMBY'),(17,'RANDRIANASOLO'),(18,'RAKOTOZAFY'),(19,'RAFANOMEZANTSOA'),
 (20,'RAMAROSON'),(21,'RASAMOELINA'),(22,'RAVOAJANAHARY'),(23,'ANDRIATSITOHAINA'),(24,'RAZAKAMANANA');

CREATE TEMP TABLE t_prenoms (i INTEGER PRIMARY KEY, prenom TEXT, sexe TEXT);
INSERT INTO t_prenoms (i, prenom, sexe) VALUES
 (0,'Hasina','F'),(1,'Tojo','M'),(2,'Fanja','F'),(3,'Rado','M'),(4,'Vonjy','M'),
 (5,'Mialy','F'),(6,'Fitiavana','F'),(7,'Ny Aina','M'),(8,'Tahiana','M'),(9,'Onja','F'),
 (10,'Sitraka','M'),(11,'Kanto','F'),(12,'Mahery','M'),(13,'Lova','F'),(14,'Faniry','F'),
 (15,'Toky','M'),(16,'Nomena','F'),(17,'Hery','M'),(18,'Sarobidy','F'),(19,'Mendrika','F'),
 (20,'Tsiry','M'),(21,'Ravo','F'),(22,'Mamitiana','M'),(23,'Zo','F'),(24,'Andry','M'),
 (25,'Tiavina','F'),(26,'Haja','M'),(27,'Volana','F'),(28,'Fenitra','M'),(29,'Narindra','F');

-- Modèles d'évaluation : 3 par semestre
CREATE TEMP TABLE t_evals (periode TEXT, type TEXT, suffixe TEXT, date_base TEXT, bareme REAL, coef REAL);
INSERT INTO t_evals VALUES
 ('Semestre 1', 'Devoir', 'Devoir 1',          '2025-11-03', 20, 1),
 ('Semestre 1', 'TP',     'TP 1',              '2025-12-01', 10, 1),
 ('Semestre 1', 'Examen', 'Examen semestre 1', '2026-02-02', 20, 2),
 ('Semestre 2', 'Devoir', 'Devoir 2',          '2026-03-23', 20, 1),
 ('Semestre 2', 'TP',     'TP 2',              '2026-05-04', 10, 1),
 ('Semestre 2', 'Examen', 'Examen semestre 2', '2026-07-06', 20, 2);

-- ---------------------------------------------------------------------
-- 2. Professeurs
-- ---------------------------------------------------------------------
INSERT OR IGNORE INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie)
SELECT p.email, (SELECT h FROM t_hash), (SELECT id FROM roles WHERE nom = 'professeur'), 1
FROM t_profs p;

INSERT OR IGNORE INTO professeurs (utilisateur_id, nom, prenom, specialite)
SELECT u.id, p.nom, p.prenom, p.specialite
FROM t_profs p
JOIN utilisateurs u ON u.email = p.email;

-- ---------------------------------------------------------------------
-- 3. Structure : classes, matières, enseignements
-- ---------------------------------------------------------------------
INSERT OR IGNORE INTO classes (annee_scolaire_id, nom, niveau)
SELECT a.id, c.nom, c.niveau
FROM t_classes c, annees_scolaires a
WHERE a.libelle = '2025-2026';

INSERT OR IGNORE INTO matieres (code, nom, classe_id)
SELECT CASE
           WHEN e.classe = 'L2INFO' AND e.matiere IN ('INFO201', 'MATH201') THEN tm.code
           ELSE tm.code || '_' || e.classe
       END,
       tm.nom,
       c.id
FROM t_ens e
JOIN t_matieres tm ON tm.code = e.matiere
JOIN t_classes tc ON tc.code = e.classe
JOIN classes c ON c.nom = tc.nom
               AND c.annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE libelle = '2025-2026');

INSERT OR IGNORE INTO enseignements (professeur_id, matiere_id, classe_id, coefficient)
SELECT pr.id, m.id, c.id, e.coef
FROM t_ens e
JOIN t_classes tc ON tc.code = e.classe
JOIN classes c ON c.nom = tc.nom
               AND c.annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE libelle = '2025-2026')
JOIN matieres m ON m.classe_id = c.id
                AND m.code = CASE
                    WHEN e.classe = 'L2INFO' AND e.matiere IN ('INFO201', 'MATH201') THEN e.matiere
                    ELSE e.matiere || '_' || e.classe
                END
JOIN utilisateurs u ON u.email = e.prof
JOIN professeurs pr ON pr.utilisateur_id = u.id;

-- ---------------------------------------------------------------------
-- 4. Élèves (compte + fiche + inscription)
--    e-mail : <code classe>.<n>@etu.ecole.mg   matricule : T<code classe><n>
-- ---------------------------------------------------------------------
CREATE TEMP TABLE t_eleves AS
WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 60)
SELECT c.code, c.k, c.nom AS classe, s.n,
       lower(c.code) || '.' || printf('%03d', s.n) || '@etu.ecole.mg' AS email,
       'T' || c.code || printf('%03d', s.n) AS matricule,
       (SELECT nom FROM t_noms WHERE i = (s.n * 7 + c.k * 3) % 25) AS nom,
       pn.prenom, pn.sexe,
       date(c.annee_naissance || '-01-01', '+' || ((s.n * 37 + c.k * 11) % 365) || ' days') AS date_naissance,
       '+261 3' || ((s.n + c.k) % 4) || ' ' || printf('%02d', (s.n * 13) % 100) || ' '
              || printf('%03d', (s.n * 271 + c.k * 7) % 1000) || ' ' || printf('%02d', (s.n * 17 + c.k) % 100) AS telephone,
       'Lot ' || (s.n * 3 + c.k) || ' ' || CASE (s.n + c.k) % 5
            WHEN 0 THEN 'Analakely' WHEN 1 THEN 'Ankatso' WHEN 2 THEN 'Ambohijatovo'
            WHEN 3 THEN 'Isoraka' ELSE 'Ankorondrano' END || ', Antananarivo' AS adresse,
       CASE WHEN s.n % 29 = 0 THEN 'abandon'
            WHEN s.n % 10 = 3 THEN 'redoublant'
            ELSE 'inscrit' END AS statut
FROM t_classes c
JOIN seq s ON s.n <= c.effectif
JOIN t_prenoms pn ON pn.i = (s.n * 11 + c.k * 5) % 30;

INSERT OR IGNORE INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie)
SELECT email, (SELECT h FROM t_hash), (SELECT id FROM roles WHERE nom = 'eleve'), 1
FROM t_eleves;

INSERT OR IGNORE INTO eleves (utilisateur_id, matricule, nom, prenom, date_naissance, sexe, telephone, adresse)
SELECT u.id, t.matricule, t.nom, t.prenom, t.date_naissance, t.sexe,
       CASE WHEN t.n % 6 = 0 THEN NULL ELSE t.telephone END,
       CASE WHEN t.n % 8 = 0 THEN NULL ELSE t.adresse END
FROM t_eleves t
JOIN utilisateurs u ON u.email = t.email;

INSERT OR IGNORE INTO inscriptions (eleve_id, classe_id, date_inscription, statut)
SELECT el.id, c.id, '2025-10-0' || (1 + t.n % 5), t.statut
FROM t_eleves t
JOIN eleves el ON el.matricule = t.matricule
JOIN classes c ON c.nom = t.classe
              AND c.annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE libelle = '2025-2026');

-- ---------------------------------------------------------------------
-- 5. Évaluations : 6 par enseignement (titre = matière — modèle)
-- ---------------------------------------------------------------------
INSERT INTO evaluations (enseignement_id, periode_id, type_id, titre, date_evaluation, bareme, coefficient)
SELECT en.id, p.id, ty.id,
       m.nom || ' — ' || ev.suffixe,
       date(ev.date_base, '+' || (en.id % 12) || ' days'),
       ev.bareme, ev.coef
FROM t_ens te
JOIN t_classes tc ON tc.code = te.classe
JOIN classes c ON c.nom = tc.nom
              AND c.annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE libelle = '2025-2026')
JOIN matieres m ON m.classe_id = c.id
                AND m.code = CASE
                    WHEN te.classe = 'L2INFO' AND te.matiere IN ('INFO201', 'MATH201') THEN te.matiere
                    ELSE te.matiere || '_' || te.classe
                END
JOIN enseignements en ON en.classe_id = c.id AND en.matiere_id = m.id
CROSS JOIN t_evals ev
JOIN periodes p ON p.annee_scolaire_id = c.annee_scolaire_id AND p.libelle = ev.periode
JOIN types_evaluation ty ON ty.libelle = ev.type
WHERE NOT EXISTS (
    SELECT 1 FROM evaluations x
    WHERE x.enseignement_id = en.id AND x.periode_id = p.id AND x.titre = m.nom || ' — ' || ev.suffixe
);

-- ---------------------------------------------------------------------
-- 6. Notes : une par (évaluation, élève actif de la classe)
--    niveau de l'élève : 5..16 ; variation par évaluation : -4..+4 ; TP : +1
--    les abandons n'ont des notes qu'au semestre 1 ; ~3 % d'absences
-- ---------------------------------------------------------------------
INSERT OR IGNORE INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par)
SELECT x.evaluation_id, x.inscription_id,
       CASE WHEN x.absent = 1 THEN NULL
            ELSE round(max(0, min(20, x.note20)) * x.bareme / 20.0 * 2) / 2.0 END,
       x.absent,
       x.saisi_par
FROM (
    SELECT ev.id AS evaluation_id, i.id AS inscription_id, ev.bareme,
           pr.utilisateur_id AS saisi_par,
           CASE WHEN (i.eleve_id * 31 + ev.id * 17) % 37 = 0 THEN 1 ELSE 0 END AS absent,
           5 + (i.eleve_id * 37) % 12
             + ((i.eleve_id * 13 + ev.id * 29) % 9) - 4
             + CASE WHEN ty.libelle = 'TP' THEN 1 ELSE 0 END AS note20
    FROM evaluations ev
    JOIN enseignements en ON en.id = ev.enseignement_id
    JOIN professeurs pr ON pr.id = en.professeur_id
    JOIN types_evaluation ty ON ty.id = ev.type_id
    JOIN periodes p ON p.id = ev.periode_id
    JOIN inscriptions i ON i.classe_id = en.classe_id
    WHERE ev.supprime_le IS NULL
      AND (i.statut IN ('inscrit', 'redoublant') OR (i.statut = 'abandon' AND p.libelle = 'Semestre 1'))
) x;

-- ---------------------------------------------------------------------
-- 7. Cas de démonstration des alertes
--    Deux étudiants de L2INFO n'ont volontairement pas de note à cette
--    évaluation passée ; les autres étudiants actifs sont notés.
-- ---------------------------------------------------------------------
INSERT INTO evaluations (enseignement_id, periode_id, type_id, titre, date_evaluation, bareme, coefficient)
SELECT en.id, p.id, ty.id, 'Évaluation de démonstration — notes manquantes',
       '2026-11-15', 20, 1
FROM enseignements en
JOIN classes c ON c.id = en.classe_id AND c.nom = 'L2 Informatique'
JOIN matieres m ON m.id = en.matiere_id AND m.code = 'INFO201'
JOIN periodes p ON p.annee_scolaire_id = c.annee_scolaire_id AND p.libelle = 'Semestre 2'
JOIN types_evaluation ty ON ty.libelle = 'Examen'
WHERE NOT EXISTS (
    SELECT 1 FROM evaluations ev
    WHERE ev.enseignement_id = en.id
      AND ev.titre = 'Évaluation de démonstration — notes manquantes'
);

INSERT OR IGNORE INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par)
SELECT ev.id, i.id, 12, 0, u.id
FROM evaluations ev
JOIN enseignements en ON en.id = ev.enseignement_id
JOIN classes c ON c.id = en.classe_id AND c.nom = 'L2 Informatique'
JOIN inscriptions i ON i.classe_id = c.id AND i.statut IN ('inscrit', 'redoublant')
JOIN eleves el ON el.id = i.eleve_id AND el.supprime_le IS NULL
JOIN utilisateurs u ON u.email = 'prof.rakoto@ecole.mg'
WHERE ev.titre = 'Évaluation de démonstration — notes manquantes'
  AND el.matricule NOT IN ('TL2INFO001', 'TL2INFO002')
  AND NOT EXISTS (
      SELECT 1 FROM inscriptions_transferts t
      WHERE t.inscription_id = i.id AND t.retour_le IS NULL
  );

-- ---------------------------------------------------------------------
-- 8. Nettoyage
-- ---------------------------------------------------------------------
DROP TABLE t_hash;
DROP TABLE t_profs;
DROP TABLE t_matieres;
DROP TABLE t_classes;
DROP TABLE t_ens;
DROP TABLE t_noms;
DROP TABLE t_prenoms;
DROP TABLE t_evals;
DROP TABLE t_eleves;

COMMIT;

-- Contrôle rapide après chargement :
--   SELECT c.nom, COUNT(*) FROM inscriptions i JOIN classes c ON c.id = i.classe_id GROUP BY c.nom;
--   SELECT COUNT(*) FROM notes;
