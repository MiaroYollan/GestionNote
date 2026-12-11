-- =====================================================================
--  GESTION DE NOTES D'ÉTUDIANTS : base SQLite
--  Besoins couverts : authentification, autorisation (rôles),
--  liste, détail + historique, suppression logique, tableau de bord,
--  profil/paramètres, retour utilisateur (notifications).
-- =====================================================================

PRAGMA foreign_keys = ON;   -- à exécuter à CHAQUE connexion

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
    email_verifie_le     TEXT,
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

CREATE TABLE jetons_verification_email (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL UNIQUE
                    REFERENCES utilisateurs(id) ON DELETE CASCADE,
    email_a_verifier TEXT    NOT NULL,
    jeton_hash      TEXT    NOT NULL UNIQUE,
    expire_le       TEXT    NOT NULL,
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
    classe_id    INTEGER NOT NULL REFERENCES classes(id) ON DELETE RESTRICT,
    description  TEXT,
    supprime_le  TEXT
);

-- Une matière appartient à une classe ; un enseignement relie cette matière,
-- son professeur et la classe afin de conserver le coefficient et les évaluations.
CREATE TABLE enseignements (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    professeur_id   INTEGER NOT NULL REFERENCES professeurs(id) ON DELETE RESTRICT,
    matiere_id      INTEGER NOT NULL REFERENCES matieres(id)    ON DELETE RESTRICT,
    classe_id       INTEGER NOT NULL REFERENCES classes(id)     ON DELETE CASCADE,
    coefficient     REAL    NOT NULL DEFAULT 1 CHECK (coefficient > 0),
    UNIQUE (matiere_id, classe_id)                  -- une matière a un seul titulaire par classe
);

-- Une matière appartient à une classe unique ; les enseignements doivent respecter cette association.
CREATE TRIGGER trg_enseignements_matiere_classe_insert
BEFORE INSERT ON enseignements
WHEN (SELECT classe_id FROM matieres WHERE id = NEW.matiere_id) IS NOT NEW.classe_id
BEGIN SELECT RAISE(ABORT, 'La matière ne correspond pas à la classe de l’enseignement'); END;

CREATE TRIGGER trg_enseignements_matiere_classe_update
BEFORE UPDATE OF matiere_id, classe_id ON enseignements
WHEN (SELECT classe_id FROM matieres WHERE id = NEW.matiere_id) IS NOT NEW.classe_id
BEGIN SELECT RAISE(ABORT, 'La matière ne correspond pas à la classe de l’enseignement'); END;

CREATE TRIGGER trg_matieres_classe_immutable
BEFORE UPDATE OF classe_id ON matieres
WHEN OLD.classe_id IS NOT NEW.classe_id
 AND EXISTS (SELECT 1 FROM enseignements WHERE matiere_id = OLD.id)
BEGIN SELECT RAISE(ABORT, 'Une matière enseignée ne peut pas changer de classe'); END;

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

-- Historique des changements de classe sans déplacer les anciennes notes.
CREATE TABLE inscriptions_transferts (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    inscription_id  INTEGER NOT NULL REFERENCES inscriptions(id) ON DELETE RESTRICT,
    transfere_le    TEXT NOT NULL DEFAULT (datetime('now')),
    retour_le        TEXT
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
    action             TEXT    NOT NULL DEFAULT 'MODIFICATION',
    ancienne_valeur    REAL,
    nouvelle_valeur    REAL,
    ancien_absent      INTEGER,
    nouvel_absent      INTEGER,
    ancien_statut      TEXT,
    nouveau_statut     TEXT,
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

-- Journal des événements sensibles. Les identifiants sont conservés sans clé
-- étrangère afin de préserver les traces après suppression définitive.
CREATE TABLE AuditLog (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    action          TEXT NOT NULL,
    actor_user_id   INTEGER,
    target_user_id  INTEGER,
    target_type     TEXT,
    target_id       INTEGER,
    created_at      TEXT NOT NULL DEFAULT (datetime('now'))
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
CREATE INDEX ix_auditlog_created       ON AuditLog(created_at, id);
CREATE INDEX ix_auditlog_action        ON AuditLog(action, created_at);
CREATE INDEX ix_auditlog_actor         ON AuditLog(actor_user_id, created_at);
CREATE INDEX ix_auditlog_target_user   ON AuditLog(target_user_id, created_at);

-- =====================================================================
-- 7. TRIGGERS (règles métier garanties par la base)
-- =====================================================================

-- Les mises à jour de rôle et suppressions définitives restent tracées,
-- même si elles sont déclenchées en dehors des contrôleurs HTTP.
CREATE TRIGGER IF NOT EXISTS trg_auditlog_role_change
AFTER UPDATE OF role_id ON utilisateurs
WHEN OLD.role_id <> NEW.role_id
BEGIN
    INSERT INTO AuditLog (action, target_user_id, target_type, target_id)
    VALUES ('ROLE_CHANGED', NEW.id, 'utilisateur', NEW.id);
END;

CREATE TRIGGER IF NOT EXISTS trg_auditlog_user_delete
AFTER DELETE ON utilisateurs
BEGIN
    INSERT INTO AuditLog (action, target_user_id, target_type, target_id)
    VALUES ('PERMANENT_DELETE', OLD.id, 'utilisateur', OLD.id);
END;

CREATE TRIGGER IF NOT EXISTS trg_auditlog_student_delete
AFTER DELETE ON eleves
BEGIN
    INSERT INTO AuditLog (action, target_user_id, target_type, target_id)
    VALUES ('PERMANENT_DELETE', OLD.utilisateur_id, 'eleve', OLD.id);
END;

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
        (note_id, action, ancienne_valeur, nouvelle_valeur, ancien_absent, nouvel_absent,
         ancien_statut, nouveau_statut, modifie_par)
    VALUES
        (OLD.id, 'MODIFICATION', OLD.valeur, NEW.valeur, OLD.absent, NEW.absent,
         CASE WHEN OLD.absent = 1 THEN 'Absent' WHEN OLD.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END,
         CASE WHEN NEW.absent = 1 THEN 'Absent' WHEN NEW.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END,
         COALESCE(NEW.modifie_par, OLD.modifie_par, NEW.saisi_par));
    UPDATE notes SET modifie_le = datetime('now') WHERE id = NEW.id;
END;

CREATE TRIGGER trg_notes_historique_insert
AFTER INSERT ON notes
BEGIN
    INSERT INTO historique_notes
        (note_id, action, nouvelle_valeur, nouvel_absent, ancien_statut, nouveau_statut, modifie_par)
    VALUES
        (NEW.id, 'CREATION', NEW.valeur, NEW.absent, 'Non noté',
         CASE WHEN NEW.absent = 1 THEN 'Absent' WHEN NEW.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END,
         NEW.saisi_par);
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

-- Chaque matière active de la classe est présente par période, même sans note.
CREATE VIEW v_moyennes_matiere AS
WITH cours AS (
    SELECT i.id AS inscription_id, i.eleve_id, i.classe_id,
           ens.id AS enseignement_id, m.nom AS matiere,
           COALESCE(ens.coefficient, 1) AS coef_matiere, p.id AS periode_id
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
SELECT cours.inscription_id, cours.eleve_id, cours.classe_id,
       cours.enseignement_id, cours.matiere, cours.coef_matiere, cours.periode_id,
       COALESCE(ROUND(moyennes_notees.moyenne, 2), 0) AS moyenne_matiere
FROM cours
LEFT JOIN moyennes_notees ON moyennes_notees.inscription_id = cours.inscription_id
    AND moyennes_notees.enseignement_id = cours.enseignement_id
    AND moyennes_notees.periode_id = cours.periode_id;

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
