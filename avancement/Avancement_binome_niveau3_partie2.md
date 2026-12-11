# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
<<<<<<< HEAD
| Membre 1 (nom, prénom) |  |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (nom, prénom) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | … |
| Adresse du dépôt Git | … |
=======
| Membre 1 (nom, prénom) | MiaroYollan |
| ETU 1 (numéro étudiant du membre 1) | ETU004304 |
| Membre 2 (nom, prénom) | Omerta2005 |
| ETU 2 (numéro étudiant du membre 2) | ETU004180 |
| Contexte choisi (gargote, papeterie, autre) | gestionNote |
| Nom du projet | GestionNote |
| Adresse du dépôt Git | https://github.com/MiaroYollan/GestionNote.git |
>>>>>>> alerte

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11/12/2026 |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | ETU004180 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU004180 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU004180 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | ETU004180 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | ETU004180 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La restauration porte uniquement sur l’élément choisi : elle ne restaure pas automatiquement ses éléments liés. Les inscriptions d’un élève restent conservées. Une évaluation ne peut être restaurée que si sa matière et son professeur sont actifs ; il faut donc restaurer ces éléments d’abord. Cette règle évite de réactiver des données dans un contexte incomplet et préserve l’historique scolaire.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La corbeille n’est pas vidée automatiquement : une purge après délai pourrait effacer des données scolaires ou des traces d’audit utiles. La suppression définitive reste une action manuelle de l’administrateur, avec confirmation et vérification des dépendances.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU004304 |
| Alerte de commandes en retard | [x] | 11/12/2026 | ETU004304 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | ETU004304 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | ETU004304 |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | ETU004304 |
**Définitions retenues :**

- Seuil de stock bas (adapté au contexte scolaire) : moyenne générale strictement inférieure à 10/20. La moyenne est calculée à partir des notes disponibles ; les élèves sans note ne déclenchent pas cette alerte.
- Critère d'une commande en retard (adapté au contexte scolaire) : évaluation dont la date est passée et pour laquelle au moins un élève actif de la classe n'a pas encore de note. Une absence enregistrée n'est pas considérée comme une note manquante.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
WITH roster AS (
    SELECT i.id AS inscription_id,
           e.id AS eleve_id,
           e.nom || ' ' || e.prenom AS eleve,
           e.matricule,
           c.id AS classe_id,
           c.nom || ' (' || a.libelle || ')' AS classe
    FROM inscriptions i
    JOIN eleves e ON e.id = i.eleve_id AND e.supprime_le IS NULL
    JOIN classes c ON c.id = i.classe_id
    JOIN annees_scolaires a ON a.id = c.annee_scolaire_id
    WHERE i.statut IN ('inscrit', 'redoublant')
      AND NOT EXISTS (
          SELECT 1
          FROM inscriptions_transferts t
          WHERE t.inscription_id = i.id AND t.retour_le IS NULL
      )
),
matiere_moyennes AS (
    SELECT r.inscription_id,
           COALESCE(ens.coefficient, 1) AS coefficient_matiere,
           COALESCE(
               ROUND(
                   SUM(v.note_sur_20 * v.coef_evaluation)
                   / NULLIF(SUM(v.coef_evaluation), 0),
                   2
               ),
               0
           ) AS moyenne_matiere,
           COUNT(v.note_sur_20) AS notes_count
    FROM roster r
    JOIN matieres m
      ON m.classe_id = r.classe_id AND m.supprime_le IS NULL
    LEFT JOIN enseignements ens
      ON ens.matiere_id = m.id AND ens.classe_id = r.classe_id
    LEFT JOIN v_notes_detail v
      ON v.inscription_id = r.inscription_id
     AND v.enseignement_id = ens.id
     AND v.absent = 0
     AND v.note_sur_20 IS NOT NULL
    GROUP BY r.inscription_id, m.id, ens.coefficient
),
moyennes AS (
    SELECT r.eleve_id,
           r.eleve,
           r.matricule,
           r.classe_id,
           r.classe,
           COALESCE(
               ROUND(
                   SUM(mm.moyenne_matiere * mm.coefficient_matiere)
                   / NULLIF(SUM(mm.coefficient_matiere), 0),
                   2
               ),
               0
           ) AS moyenne,
           COALESCE(SUM(mm.notes_count), 0) AS notes_count
    FROM roster r
    LEFT JOIN matiere_moyennes mm ON mm.inscription_id = r.inscription_id
    GROUP BY r.inscription_id, r.eleve_id, r.eleve, r.matricule, r.classe_id, r.classe
)
SELECT eleve_id, eleve, classe_id, classe, matricule, moyenne
FROM moyennes
WHERE moyenne < 10
  AND notes_count > 0
ORDER BY moyenne ASC, eleve ASC;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 | ETU004180 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 | ETU004180 |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | ETU004180 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11/12/2026 | ETU004180 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
<<<<<<< HEAD
| Etape 3 | Codex | Comment ca marche le changement de language ? |  | Creation d'une table de converertion dans Translator.php |
=======
| Alerte | copilot | creation d'une alerte pour moyenne inferieur a 10 et note en retard | regarder la section alerte, avec les alertes | creation d'une requete | 
>>>>>>> alerte

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

On sait maintenant comment pourais marcher la traduction d'une page dans differente langues

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Creation des alertes |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
