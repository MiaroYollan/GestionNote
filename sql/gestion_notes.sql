-- =====================================================================
--  GESTION DE NOTES D'ÉTUDIANTS : base SQLite
--  Besoins couverts : authentification, autorisation (rôles),
--  liste, détail + historique, suppression logique, tableau de bord,
--  profil/paramètres, retour utilisateur (notifications).
-- =====================================================================

PRAGMA foreign_keys = ON;   -- à exécuter à CHAQUE connexion

-- ---------------------------------------------------------------------
-- 0. NETTOYAGE (pratique en développement)
-- ---------------------------------------------------------------------
DROP VIEW  IF EXISTS v_stats_classe;
DROP VIEW  IF EXISTS v_moyennes_generales;
DROP VIEW  IF EXISTS v_moyennes_matiere;
DROP VIEW  IF EXISTS v_notes_detail;
DROP TABLE IF EXISTS journal_actions;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS historique_notes;
DROP TABLE IF EXISTS notes;
DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS types_evaluation;
DROP TABLE IF EXISTS periodes;
DROP TABLE IF EXISTS inscriptions;
DROP TABLE IF EXISTS enseignements;
DROP TABLE IF EXISTS matieres;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS annees_scolaires;
DROP TABLE IF EXISTS jetons_reinitialisation;
DROP TABLE IF EXISTS preferences_utilisateur;
DROP TABLE IF EXISTS eleves;
DROP TABLE IF EXISTS professeurs;
DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS roles;

-- =====================================================================
-- 1. AUTHENTIFICATION ET AUTORISATION
-- =====================================================================

-- RELATION 1-n : un rôle a plusieurs utilisateurs
CREATE TABLE roles (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE
         CHECK (nom IN ('admin', 'professeur', 'eleve'))
);

CREATE TABLE utilisateurs (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    email                TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash    TEXT    NOT NULL,           -- JAMAIS en clair (bcrypt/argon2)
    role_id              INTEGER NOT NULL
                         REFERENCES roles(id) ON DELETE RESTRICT,
    actif                INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
    email_verifie        INTEGER NOT NULL DEFAULT 0 CHECK (email_verifie IN (0,1)),
    tentatives_echouees  INTEGER NOT NULL DEFAULT 0, -- limite de tentatives
    verrouille_jusqua    TEXT,                       -- blocage temporaire
    derniere_connexion   TEXT,
    cree_le              TEXT    NOT NULL DEFAULT (datetime('now')),
    modifie_le           TEXT    NOT NULL DEFAULT (datetime('now')),
    supprime_le          TEXT                        -- suppression logique
);

-- RELATION 1-n : un utilisateur a plusieurs jetons de réinitialisation
CREATE TABLE jetons_reinitialisation (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL
                    REFERENCES utilisateurs(id) ON DELETE CASCADE,
    jeton_hash      TEXT    NOT NULL UNIQUE,         -- on stocke le hash du jeton
    expire_le       TEXT    NOT NULL,                -- jeton toujours expirable
    utilise         INTEGER NOT NULL DEFAULT 0 CHECK (utilise IN (0,1)),
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- RELATION 1-1 : un utilisateur a exactement une ligne de préférences
CREATE TABLE preferences_utilisateur (
    utilisateur_id        INTEGER PRIMARY KEY
                          REFERENCES utilisateurs(id) ON DELETE CASCADE,
    langue                TEXT    NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr','en','mg')),
    notifications_email   INTEGER NOT NULL DEFAULT 1 CHECK (notifications_email IN (0,1)),
    theme                 TEXT    NOT NULL DEFAULT 'clair' CHECK (theme IN ('clair','sombre')),
    lignes_par_page       INTEGER NOT NULL DEFAULT 20 CHECK (lignes_par_page BETWEEN 5 AND 100)
);

-- =====================================================================
-- 2. PERSONNES : ÉLÈVES ET PROFESSEURS
-- =====================================================================

-- RELATION 1-1 : un élève <-> un compte utilisateur (UNIQUE sur la clé étrangère)
CREATE TABLE eleves (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id   INTEGER NOT NULL UNIQUE
                     REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    matricule        TEXT    NOT NULL UNIQUE,
    nom              TEXT    NOT NULL,
    prenom           TEXT    NOT NULL,
    date_naissance   TEXT,
    sexe             TEXT    CHECK (sexe IN ('M','F')),
    telephone        TEXT,
    adresse          TEXT,
    cree_le          TEXT    NOT NULL DEFAULT (datetime('now')),
    supprime_le      TEXT
);

-- RELATION 1-1 : un professeur <-> un compte utilisateur
CREATE TABLE professeurs (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id   INTEGER NOT NULL UNIQUE
                     REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    nom              TEXT    NOT NULL,
    prenom           TEXT    NOT NULL,
    specialite       TEXT,
    telephone        TEXT,
    cree_le          TEXT    NOT NULL DEFAULT (datetime('now')),
    supprime_le      TEXT
);

-- =====================================================================
-- 3. STRUCTURE PÉDAGOGIQUE
-- =====================================================================

CREATE TABLE annees_scolaires (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle     TEXT NOT NULL UNIQUE,               -- ex : '2025-2026'
    date_debut  TEXT NOT NULL,
    date_fin    TEXT NOT NULL,
    courante    INTEGER NOT NULL DEFAULT 0 CHECK (courante IN (0,1)),
    CHECK (date_fin > date_debut)
);
-- Une seule année courante à la fois
CREATE UNIQUE INDEX ux_annee_courante ON annees_scolaires(courante) WHERE courante = 1;

-- RELATION 1-n : une année a plusieurs classes
CREATE TABLE classes (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    annee_scolaire_id  INTEGER NOT NULL
                       REFERENCES annees_scolaires(id) ON DELETE RESTRICT,
    nom                TEXT NOT NULL,               -- ex : 'L2 Informatique'
    niveau             TEXT,
    UNIQUE (annee_scolaire_id, nom)
);

-- RELATION 1-n : une année a plusieurs périodes (semestres / trimestres)
CREATE TABLE periodes (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    annee_scolaire_id  INTEGER NOT NULL
                       REFERENCES annees_scolaires(id) ON DELETE CASCADE,
    libelle            TEXT NOT NULL,               -- ex : 'Semestre 1'
    date_debut         TEXT NOT NULL,
    date_fin           TEXT NOT NULL,
    UNIQUE (annee_scolaire_id, libelle),
    CHECK (date_fin > date_debut)
);

CREATE TABLE matieres (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    code         TEXT NOT NULL UNIQUE,              -- ex : 'INFO101'
    nom          TEXT NOT NULL,
    description  TEXT,
    supprime_le  TEXT
);

-- RELATION n-n (ternaire) : un professeur enseigne une matière à une classe
--   * un prof peut enseigner plusieurs matières / classes
--   * une matière est enseignée dans plusieurs classes, par plusieurs profs
CREATE TABLE enseignements (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    professeur_id   INTEGER NOT NULL REFERENCES professeurs(id) ON DELETE RESTRICT,
    matiere_id      INTEGER NOT NULL REFERENCES matieres(id)    ON DELETE RESTRICT,
    classe_id       INTEGER NOT NULL REFERENCES classes(id)     ON DELETE CASCADE,
    coefficient     REAL    NOT NULL DEFAULT 1 CHECK (coefficient > 0),
    UNIQUE (matiere_id, classe_id)                  -- une matière a un seul titulaire par classe
);

-- RELATION n-n : élèves <-> classes (avec attributs), historique d'une année à l'autre
CREATE TABLE inscriptions (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    eleve_id          INTEGER NOT NULL REFERENCES eleves(id)  ON DELETE RESTRICT,
    classe_id         INTEGER NOT NULL REFERENCES classes(id) ON DELETE RESTRICT,
    date_inscription  TEXT    NOT NULL DEFAULT (date('now')),
    statut            TEXT    NOT NULL DEFAULT 'inscrit'
                      CHECK (statut IN ('inscrit','redoublant','abandon','diplome')),
    UNIQUE (eleve_id, classe_id)
);

-- =====================================================================
-- 4. ÉVALUATIONS ET NOTES
-- =====================================================================

-- Table de référence : Devoir, Examen, TP, Oral...
CREATE TABLE types_evaluation (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle  TEXT NOT NULL UNIQUE
);

-- RELATION 1-n : un enseignement a plusieurs évaluations
-- RELATION 1-n : une période a plusieurs évaluations
-- RELATION 1-n : un type a plusieurs évaluations
CREATE TABLE evaluations (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    enseignement_id  INTEGER NOT NULL REFERENCES enseignements(id)   ON DELETE CASCADE,
    periode_id       INTEGER NOT NULL REFERENCES periodes(id)        ON DELETE RESTRICT,
    type_id          INTEGER NOT NULL REFERENCES types_evaluation(id) ON DELETE RESTRICT,
    titre            TEXT    NOT NULL,
    date_evaluation  TEXT    NOT NULL,
    bareme           REAL    NOT NULL DEFAULT 20 CHECK (bareme > 0),   -- note maximale
    coefficient      REAL    NOT NULL DEFAULT 1  CHECK (coefficient > 0),
    cree_le          TEXT    NOT NULL DEFAULT (datetime('now')),
    supprime_le      TEXT
);

-- RELATION n-n : élèves (via inscription) <-> évaluations, porteuse de la note
CREATE TABLE notes (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    evaluation_id   INTEGER NOT NULL REFERENCES evaluations(id)  ON DELETE CASCADE,
    inscription_id  INTEGER NOT NULL REFERENCES inscriptions(id) ON DELETE CASCADE,
    valeur          REAL    CHECK (valeur IS NULL OR valeur >= 0),
    absent          INTEGER NOT NULL DEFAULT 0 CHECK (absent IN (0,1)),
    commentaire     TEXT,
    saisi_par       INTEGER NOT NULL REFERENCES utilisateurs(id),
    modifie_par     INTEGER REFERENCES utilisateurs(id),
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now')),
    modifie_le      TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (evaluation_id, inscription_id),          -- une seule note par élève et par évaluation
    CHECK (NOT (absent = 1 AND valeur IS NOT NULL))  -- absent => pas de valeur
);

-- RELATION 1-n : une note a plusieurs entrées d'historique (alimentée par trigger)
CREATE TABLE historique_notes (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    note_id            INTEGER NOT NULL REFERENCES notes(id) ON DELETE CASCADE,
    ancienne_valeur    REAL,
    nouvelle_valeur    REAL,
    ancien_absent      INTEGER,
    nouvel_absent      INTEGER,
    modifie_par        INTEGER REFERENCES utilisateurs(id),
    modifie_le         TEXT NOT NULL DEFAULT (datetime('now')),
    motif              TEXT
);

-- =====================================================================
-- 5. RETOUR UTILISATEUR ET TRAÇABILITÉ
-- =====================================================================

-- RELATION 1-n : un utilisateur reçoit plusieurs notifications
CREATE TABLE notifications (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE CASCADE,
    type            TEXT NOT NULL DEFAULT 'info' CHECK (type IN ('info','succes','alerte','erreur')),
    message         TEXT NOT NULL,
    lue             INTEGER NOT NULL DEFAULT 0 CHECK (lue IN (0,1)),
    cree_le         TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Journal d'audit (qui a fait quoi, quand)
CREATE TABLE journal_actions (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    action          TEXT NOT NULL,          -- 'CREATE', 'UPDATE', 'DELETE', 'LOGIN'...
    table_cible     TEXT,
    enregistrement_id INTEGER,
    details         TEXT,
    ip              TEXT,
    cree_le         TEXT NOT NULL DEFAULT (datetime('now'))
);

-- =====================================================================
-- 6. INDEX (listes rapides, recherche, filtres)
-- =====================================================================
CREATE INDEX ix_utilisateurs_role      ON utilisateurs(role_id);
CREATE INDEX ix_eleves_nom             ON eleves(nom, prenom);
CREATE INDEX ix_professeurs_nom        ON professeurs(nom, prenom);
CREATE INDEX ix_classes_annee          ON classes(annee_scolaire_id);
CREATE INDEX ix_enseignements_prof     ON enseignements(professeur_id);
CREATE INDEX ix_enseignements_classe   ON enseignements(classe_id);
CREATE INDEX ix_inscriptions_classe    ON inscriptions(classe_id);
CREATE INDEX ix_evaluations_ens        ON evaluations(enseignement_id, periode_id);
CREATE INDEX ix_notes_inscription      ON notes(inscription_id);
CREATE INDEX ix_historique_note        ON historique_notes(note_id);
CREATE INDEX ix_notifications_user     ON notifications(utilisateur_id, lue);
CREATE INDEX ix_journal_user           ON journal_actions(utilisateur_id, cree_le);
CREATE INDEX ix_jetons_user            ON jetons_reinitialisation(utilisateur_id);

-- =====================================================================
-- 7. TRIGGERS (règles métier garanties par la base)
-- =====================================================================

-- 7.1 Une note ne peut pas dépasser le barème de l'évaluation
CREATE TRIGGER trg_notes_valeur_max_ins
BEFORE INSERT ON notes
WHEN NEW.valeur IS NOT NULL
 AND NEW.valeur > (SELECT bareme FROM evaluations WHERE id = NEW.evaluation_id)
BEGIN
    SELECT RAISE(ABORT, 'La note dépasse le barème de l''évaluation');
END;

CREATE TRIGGER trg_notes_valeur_max_upd
BEFORE UPDATE OF valeur ON notes
WHEN NEW.valeur IS NOT NULL
 AND NEW.valeur > (SELECT bareme FROM evaluations WHERE id = NEW.evaluation_id)
BEGIN
    SELECT RAISE(ABORT, 'La note dépasse le barème de l''évaluation');
END;

-- 7.2 L'élève doit être inscrit dans la classe où l'évaluation a lieu
CREATE TRIGGER trg_notes_coherence_classe
BEFORE INSERT ON notes
WHEN (SELECT i.classe_id FROM inscriptions i WHERE i.id = NEW.inscription_id)
  IS NOT (SELECT e.classe_id FROM evaluations ev
          JOIN enseignements e ON e.id = ev.enseignement_id
          WHERE ev.id = NEW.evaluation_id)
BEGIN
    SELECT RAISE(ABORT, 'L''élève n''est pas inscrit dans la classe de cette évaluation');
END;

-- 7.3 Historique automatique des modifications de notes
CREATE TRIGGER trg_notes_historique
AFTER UPDATE OF valeur, absent ON notes
WHEN OLD.valeur IS NOT NEW.valeur OR OLD.absent IS NOT NEW.absent
BEGIN
    INSERT INTO historique_notes
        (note_id, ancienne_valeur, nouvelle_valeur, ancien_absent, nouvel_absent, modifie_par)
    VALUES
        (OLD.id, OLD.valeur, NEW.valeur, OLD.absent, NEW.absent, NEW.modifie_par);
    UPDATE notes SET modifie_le = datetime('now') WHERE id = NEW.id;
END;

-- 7.4 Mise à jour automatique de modifie_le sur les utilisateurs
CREATE TRIGGER trg_utilisateurs_modifie
AFTER UPDATE ON utilisateurs
WHEN OLD.modifie_le = NEW.modifie_le
BEGIN
    UPDATE utilisateurs SET modifie_le = datetime('now') WHERE id = NEW.id;
END;

-- 7.5 Création automatique des préférences à la création d'un utilisateur (1-1)
CREATE TRIGGER trg_utilisateurs_preferences
AFTER INSERT ON utilisateurs
BEGIN
    INSERT INTO preferences_utilisateur (utilisateur_id) VALUES (NEW.id);
END;

-- =====================================================================
-- 8. VUES POUR LE TABLEAU DE BORD (mêmes calculs partout => totaux cohérents)
-- =====================================================================

-- Détail des notes ramenées sur 20
CREATE VIEW v_notes_detail AS
SELECT
    n.id                         AS note_id,
    i.id                         AS inscription_id,
    el.id                        AS eleve_id,
    el.matricule,
    el.nom || ' ' || el.prenom   AS eleve,
    c.id                         AS classe_id,
    c.nom                        AS classe,
    ens.id                       AS enseignement_id,
    m.nom                        AS matiere,
    ens.coefficient              AS coef_matiere,
    ev.id                        AS evaluation_id,
    ev.titre                     AS evaluation,
    ev.periode_id,
    ev.coefficient               AS coef_evaluation,
    ev.date_evaluation,
    ev.bareme,
    n.valeur,
    n.absent,
    CASE WHEN n.valeur IS NULL THEN NULL
         ELSE ROUND(n.valeur * 20.0 / ev.bareme, 2) END AS note_sur_20
FROM notes n
JOIN evaluations   ev  ON ev.id  = n.evaluation_id AND ev.supprime_le IS NULL
JOIN enseignements ens ON ens.id = ev.enseignement_id
JOIN matieres      m   ON m.id   = ens.matiere_id
JOIN inscriptions  i   ON i.id   = n.inscription_id
JOIN eleves        el  ON el.id  = i.eleve_id AND el.supprime_le IS NULL
JOIN classes       c   ON c.id   = i.classe_id;

-- Moyenne par élève, par matière et par période (pondérée par les coef d'évaluation)
CREATE VIEW v_moyennes_matiere AS
SELECT
    inscription_id, eleve_id, classe_id, enseignement_id, matiere,
    coef_matiere, periode_id,
    ROUND(SUM(note_sur_20 * coef_evaluation) / SUM(coef_evaluation), 2) AS moyenne_matiere
FROM v_notes_detail
WHERE note_sur_20 IS NOT NULL
GROUP BY inscription_id, enseignement_id, periode_id;

-- Moyenne générale par élève et par période (pondérée par les coef de matière)
CREATE VIEW v_moyennes_generales AS
SELECT
    inscription_id, eleve_id, classe_id, periode_id,
    ROUND(SUM(moyenne_matiere * coef_matiere) / SUM(coef_matiere), 2) AS moyenne_generale,
    RANK() OVER (
        PARTITION BY classe_id, periode_id
        ORDER BY SUM(moyenne_matiere * coef_matiere) / SUM(coef_matiere) DESC
    ) AS rang
FROM v_moyennes_matiere
GROUP BY inscription_id, periode_id;

-- Statistiques par classe et par période (cartes du tableau de bord)
CREATE VIEW v_stats_classe AS
SELECT
    c.id   AS classe_id,
    c.nom  AS classe,
    mg.periode_id,
    COUNT(*)                                             AS nb_eleves_notes,
    ROUND(AVG(mg.moyenne_generale), 2)                   AS moyenne_classe,
    MAX(mg.moyenne_generale)                             AS meilleure_moyenne,
    MIN(mg.moyenne_generale)                             AS plus_faible_moyenne,
    ROUND(100.0 * SUM(mg.moyenne_generale >= 10) / COUNT(*), 1) AS taux_reussite_pct
FROM v_moyennes_generales mg
JOIN classes c ON c.id = mg.classe_id
GROUP BY c.id, mg.periode_id;

-- =====================================================================
-- 9. DONNÉES DE RÉFÉRENCE ET JEU D'ESSAI
-- =====================================================================
INSERT INTO roles (nom) VALUES ('admin'), ('professeur'), ('eleve');
INSERT INTO types_evaluation (libelle) VALUES ('Devoir'), ('Examen'), ('TP'), ('Oral');

-- Les hash ci-dessous sont des PLACEHOLDERS : générez de vrais hash (bcrypt/argon2) côté application.
INSERT INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie) VALUES
 ('admin@ecole.mg',   '$2b$12$PLACEHOLDER_ADMIN',  1, 1),
 ('prof.rakoto@ecole.mg',  '$2b$12$PLACEHOLDER_P1', 2, 1),
 ('prof.rabe@ecole.mg',    '$2b$12$PLACEHOLDER_P2', 2, 1),
 ('andry@ecole.mg',   '$2b$12$PLACEHOLDER_E1', 3, 1),
 ('miora@ecole.mg',   '$2b$12$PLACEHOLDER_E2', 3, 1),
 ('hery@ecole.mg',    '$2b$12$PLACEHOLDER_E3', 3, 1);

-- Comptes supplémentaires pour tester la pagination du tableau de bord.
INSERT INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie) VALUES
 ('test.eleve04@ecole.mg', '$2b$12$PLACEHOLDER_E4',  3, 1),
 ('test.eleve05@ecole.mg', '$2b$12$PLACEHOLDER_E5',  3, 1),
 ('test.eleve06@ecole.mg', '$2b$12$PLACEHOLDER_E6',  3, 1),
 ('test.eleve07@ecole.mg', '$2b$12$PLACEHOLDER_E7',  3, 1),
 ('test.eleve08@ecole.mg', '$2b$12$PLACEHOLDER_E8',  3, 1),
 ('test.eleve09@ecole.mg', '$2b$12$PLACEHOLDER_E9',  3, 1),
 ('test.eleve10@ecole.mg', '$2b$12$PLACEHOLDER_E10', 3, 1),
 ('test.eleve11@ecole.mg', '$2b$12$PLACEHOLDER_E11', 3, 1),
 ('test.eleve12@ecole.mg', '$2b$12$PLACEHOLDER_E12', 3, 1),
 ('test.eleve13@ecole.mg', '$2b$12$PLACEHOLDER_E13', 3, 1),
 ('test.eleve14@ecole.mg', '$2b$12$PLACEHOLDER_E14', 3, 1),
 ('test.eleve15@ecole.mg', '$2b$12$PLACEHOLDER_E15', 3, 1);

INSERT INTO professeurs (utilisateur_id, nom, prenom, specialite) VALUES
 (2, 'RAKOTO', 'Jean', 'Programmation'),
 (3, 'RABE',   'Lalao', 'Mathématiques');

INSERT INTO eleves (utilisateur_id, matricule, nom, prenom, date_naissance, sexe) VALUES
 (4, 'ETU001', 'ANDRIAMANANA', 'Andry', '2004-03-12', 'M'),
 (5, 'ETU002', 'RAZAFY',       'Miora', '2004-07-25', 'F'),
 (6, 'ETU003', 'RANDRIA',      'Hery',  '2003-11-02', 'M');

INSERT INTO eleves (utilisateur_id, matricule, nom, prenom, date_naissance, sexe) VALUES
 (7, 'ETU004', 'RAKOTO',       'Aina',  '2004-01-14', 'F'),
 (8, 'ETU005', 'RABE',         'Tojo',  '2003-09-08', 'M'),
 (9, 'ETU006', 'ANDRIANA',     'Lina',  '2004-05-22', 'F'),
 (10, 'ETU007', 'RAZANAKOTO',  'Mamy',  '2003-12-03', 'M'),
 (11, 'ETU008', 'RANDRIAMBOA', 'Fara',  '2004-06-17', 'F'),
 (12, 'ETU009', 'RAKOTOMANGA', 'Haja',  '2003-04-29', 'M'),
 (13, 'ETU010', 'RABENJARA',   'Soa',   '2004-02-11', 'F'),
 (14, 'ETU011', 'ANDRIATSILAVO','Kanto','2003-08-20', 'M'),
 (15, 'ETU012', 'RAZAFINDRA',  'Noro',  '2004-10-06', 'F'),
 (16, 'ETU013', 'RANDRIANASOLO','Tiana','2003-07-15', 'M'),
 (17, 'ETU014', 'RAKOTONIRINA','Mialy', '2004-09-27', 'F'),
 (18, 'ETU015', 'RAVELO',      'Feno',  '2003-03-31', 'M');

INSERT INTO annees_scolaires (libelle, date_debut, date_fin, courante)
 VALUES ('2025-2026', '2025-10-01', '2026-07-31', 1);
INSERT INTO periodes (annee_scolaire_id, libelle, date_debut, date_fin) VALUES
 (1, 'Semestre 1', '2025-10-01', '2026-02-28'),
 (1, 'Semestre 2', '2026-03-01', '2026-07-31');
INSERT INTO classes (annee_scolaire_id, nom, niveau) VALUES (1, 'L2 Informatique', 'L2');

INSERT INTO matieres (code, nom) VALUES
 ('INFO201', 'Programmation web'),
 ('MATH201', 'Algèbre');

-- Matières supplémentaires réservées aux essais du détail des notes.
INSERT INTO matieres (code, nom) VALUES
 ('INFO202', 'Bases de données'),
 ('INFO203', 'Réseaux informatiques');
INSERT INTO enseignements (professeur_id, matiere_id, classe_id, coefficient) VALUES
 (1, 1, 1, 3),
 (2, 2, 1, 2);

-- Enseignements des matières supplémentaires de test.
INSERT INTO enseignements (professeur_id, matiere_id, classe_id, coefficient) VALUES
 (1, 3, 1, 2),
 (2, 4, 1, 2);
INSERT INTO inscriptions (eleve_id, classe_id) VALUES (1,1), (2,1), (3,1);

INSERT INTO inscriptions (eleve_id, classe_id) VALUES
 (4,1), (5,1), (6,1), (7,1), (8,1), (9,1), (10,1), (11,1),
 (12,1), (13,1), (14,1), (15,1);

INSERT INTO evaluations (enseignement_id, periode_id, type_id, titre, date_evaluation, bareme, coefficient) VALUES
 (1, 1, 1, 'Devoir HTML/CSS',   '2025-11-10', 20, 1),
 (1, 1, 2, 'Examen JavaScript', '2026-01-15', 20, 2),
 (2, 1, 1, 'Devoir matrices',   '2025-11-20', 10, 1),
 (2, 1, 2, 'Examen final',      '2026-01-20', 20, 2);

-- Évaluations des matières supplémentaires de test.
INSERT INTO evaluations (enseignement_id, periode_id, type_id, titre, date_evaluation, bareme, coefficient) VALUES
 (3, 1, 1, 'Projet SQL',        '2025-12-05', 20, 1),
 (4, 1, 1, 'Contrôle réseaux',  '2025-12-12', 10, 1);

INSERT INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par) VALUES
 (1,1,15,0,2),(1,2,17,0,2),(1,3,9,0,2),
 (2,1,13,0,2),(2,2,16,0,2),(2,3,8,0,2),
 (3,1,7,0,3), (3,2,9,0,3), (3,3,4,0,3),
 (4,1,12,0,3),(4,2,18,0,3),(4,3,NULL,1,3);

-- Notes supplémentaires des élèves de test (évaluation 1).
INSERT INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par) VALUES
 (1,4,14,0,2), (1,5,12,0,2), (1,6,18,0,2), (1,7,10,0,2),
 (1,8,16,0,2), (1,9,13,0,2), (1,10,19,0,2), (1,11,11,0,2),
 (1,12,8,0,2), (1,13,15,0,2), (1,14,17,0,2), (1,15,14,0,2);

-- Notes de démonstration en bases de données (évaluation 5).
INSERT INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par) VALUES
 (5,1,16,0,2), (5,2,18,0,2), (5,3,12,0,2), (5,4,15,0,2), (5,5,14,0,2),
 (5,6,19,0,2), (5,7,11,0,2), (5,8,17,0,2), (5,9,13,0,2), (5,10,20,0,2),
 (5,11,10,0,2), (5,12,9,0,2), (5,13,16,0,2), (5,14,18,0,2), (5,15,15,0,2);

-- Notes de démonstration en réseaux informatiques (évaluation 6, barème sur 10).
INSERT INTO notes (evaluation_id, inscription_id, valeur, absent, saisi_par) VALUES
 (6,1,8,0,3), (6,2,9,0,3), (6,3,6,0,3), (6,4,7,0,3), (6,5,8,0,3),
 (6,6,10,0,3), (6,7,5,0,3), (6,8,9,0,3), (6,9,7,0,3), (6,10,10,0,3),
 (6,11,6,0,3), (6,12,4,0,3), (6,13,8,0,3), (6,14,9,0,3), (6,15,7,0,3);
