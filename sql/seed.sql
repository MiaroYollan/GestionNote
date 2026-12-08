-- Jeu de données de démonstration.
-- Exécuter après `php runway migrate`, une seule fois, sur une base vide.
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
