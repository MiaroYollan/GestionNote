# Cahier des charges — Gestion des notes d’étudiants

**Travail en binôme — ITUniversity**  
**Décembre 2026**

> To-do organisée selon le sujet de l’école et adaptée au thème réel du projet. Il s’agit d’une application scolaire : les entités métier sont les étudiants, les professeurs, les classes, les matières, les évaluations et les notes. Il n’y a pas de gestion de clients, produits ou commandes.

## 1. Contexte, objectif et organisation

L’application permet de consulter les étudiants, leurs notes et leur historique, de suivre les moyennes et de contrôler les accès selon le rôle. Elle s’adresse principalement aux étudiants et aux professeurs; un administrateur gère les comptes et l’application.

- [ ] Décrire le contexte scolaire retenu et les utilisateurs de l’application.
- [ ] Se répartir les tâches communes et noter les responsabilités.
- [ ] Faire participer les deux membres à la recherche, à la conception et à la démonstration; chacun doit savoir présenter l’ensemble du projet.
- [ ] Justifier chaque choix technique (outil, méthode, bibliothèque).
- [ ] Appuyer toute valeur chiffrée (taille, contraste, durée, seuil) sur une source citée.
- [ ] Signaler clairement les décisions laissées ouvertes ou non résolues.
- [ ] Pour chaque piste de recherche retenue, écrire une réponse de 3 à 5 lignes et citer au moins une source fiable.

### Répartition des responsabilités

- **Manda — première entité de bout en bout : étudiant.** Prend en charge la fiche étudiant, depuis les données et leur persistance jusqu’à la liste, au détail, à l’historique pertinent, aux validations et aux tests.
- **Miaro — authentification et rôles.** Prend en charge les comptes, l’inscription/connexion/déconnexion et les contrôles d’accès par rôle.
- **Binôme — reste du projet.** Conception générale, classes et matières, évaluations et saisie des notes, calcul des moyennes, tableau de bord, design, intégration, documentation et démonstration.

## 2. Rôles, authentification et autorisation — Miaro

### Rôles du projet

- [ ] Définir les droits du visiteur (non connecté), de l’élève, du professeur et de l’administrateur.
- [ ] Valider la matrice ci-dessous avec le binôme avant d’appliquer les droits à toutes les routes.
- [ ] Vérifier les permissions côté serveur sur chaque route et chaque action; cacher un bouton ne constitue pas un contrôle d’accès.
- [ ] Tester les cas autorisés et interdits pour chaque rôle.

| Action | Visiteur | Élève | Professeur | Administrateur |
|---|---|---|---|---|
| Voir les pages publiques et ouvrir une session | Oui | Oui | Oui | Oui |
| Consulter ses propres notes et moyennes | Non | Oui | Non | Oui |
| Consulter les étudiants et leurs fiches | Non | À définir | Selon ses classes | Oui |
| Saisir/modifier les notes | Non | Non | Pour ses enseignements | Oui |
| Consulter le tableau de bord | Non | Ses résultats | Ses classes | Vue générale |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

### Fonctionnalités d’authentification

- [ ] Définir les règles d’inscription d’un élève; l’inscription ne doit pas permettre de choisir un rôle privilégié.
- [ ] Réaliser les écrans et traitements d’inscription, de connexion et de déconnexion.
- [ ] Stocker et vérifier les mots de passe de manière sécurisée; ne jamais les conserver en clair.
- [ ] Utiliser une session et renouveler son identifiant après connexion.
- [ ] Protéger les pages réservées aux utilisateurs connectés.
- [ ] Retourner une réponse adaptée lorsqu’un visiteur ou un rôle non autorisé tente une action interdite.
- [ ] Ajouter les protections CSRF nécessaires aux formulaires qui modifient des données.
- [ ] Tester l’authentification, les sessions et les contrôles de rôles.
- [ ] Niveau avancé : ajouter la réinitialisation du mot de passe par e-mail ou noter la limite si le service d’envoi n’est pas disponible.

**Pistes de recherche :** comment stocker un mot de passe en sécurité? Quelle différence entre session et jeton? Quelle différence entre authentification et autorisation? Où vérifier les droits?

## 3. Fonctionnalités attendues

### 3.1 Niveau 1 — Socle

#### Étudiants : première entité de bout en bout — Manda

- [ ] Définir les informations d’un étudiant : matricule, nom, prénom et informations de contact utiles; confirmer les champs obligatoires avec le binôme.
- [ ] Définir les formats, contraintes d’unicité et règles de validation.
- [ ] Créer ou vérifier la table, la migration et le modèle de l’étudiant.
- [ ] Réaliser les routes et le contrôleur associés aux étudiants.
- [ ] Réaliser une liste d’étudiants et traiter le cas d’une liste vide.
- [ ] Réaliser le détail d’un étudiant et afficher les informations scolaires pertinentes.
- [ ] Afficher l’historique des notes ou résultats de l’étudiant selon les périodes et matières disponibles.
- [ ] Traiter proprement un identifiant étudiant inexistant et interdire l’accès aux fiches non autorisées.
- [ ] Réaliser les formulaires de création et de modification si ces actions sont autorisées par les rôles convenus.
- [ ] Prévoir une confirmation avant suppression et décider si la suppression est logique; préserver l’intégrité de l’historique scolaire.
- [ ] Tester les opérations, validations, permissions et relations de la fiche étudiant.
- [ ] Préparer des données de démonstration cohérentes (étudiants, classes et résultats).

**Résultat attendu pour Manda :** une entité étudiant cohérente avec l’application scolaire, utilisable de la base de données à l’interface et servant de référence pour les autres entités.

#### Navigation et retours utilisateur — Binôme

- [ ] Organiser un menu adapté aux rôles et créer une adresse cohérente pour chaque écran.
- [ ] Prévoir une réponse adaptée pour une adresse inexistante.
- [ ] Prévoir les messages de succès et d’erreur ainsi que les états de chargement, vide et contenu.
- [ ] Éviter les doubles soumissions et ne pas afficher de détails techniques dans les messages d’erreur.

**Pistes de recherche :** que désigne une route? Comment traiter une adresse inexistante? Quels états prévoir pour un écran et comment expliquer une erreur sans exposer de détail technique?

### 3.2 Niveau 2 — Gestion des notes et suivi scolaire

#### Classes, inscriptions, matières et enseignements — Binôme

- [ ] Définir les années scolaires, classes, périodes et matières nécessaires au contexte.
- [ ] Définir les inscriptions des étudiants dans les classes et conserver leur historique scolaire.
- [ ] Relier les professeurs aux matières et aux classes qu’ils enseignent.
- [ ] Définir les règles de cohérence et les accès associés à ces relations.
- [ ] Ajouter des données de démonstration et tester les relations.

#### Évaluations, notes et historique — Binôme

- [ ] Définir les types d’évaluation (par exemple devoir, examen, TP) et les règles de notation.
- [ ] Créer une évaluation liée à un enseignement et à une période scolaire.
- [ ] Permettre au professeur autorisé de saisir et modifier les notes de ses enseignements.
- [ ] Valider le barème, la valeur de note, l’absence et l’appartenance de l’étudiant à la classe concernée.
- [ ] Conserver l’historique des changements de notes (ancienne/nouvelle valeur, auteur, date et motif si requis).
- [ ] Permettre à l’étudiant de consulter uniquement ses propres notes et résultats.
- [ ] Permettre au professeur de consulter et gérer uniquement les étudiants de ses classes/enseignements.
- [ ] Tester les calculs, les validations, les permissions et la traçabilité.

#### Listes, recherche et filtres — Binôme, avec la liste des étudiants de Manda

- [ ] Ajouter pagination, tri, recherche et filtres à la liste des étudiants selon les critères retenus.
- [ ] Filtrer les résultats par classe, matière et période lorsque ces données sont disponibles.
- [ ] Vérifier que les filtres et le tri restent cohérents avec la pagination.

**Pistes de recherche :** pagination côté client ou serveur? Comment rechercher, trier et filtrer sans charger toutes les données? En quoi consiste le problème N+1? Comment réagir à un identifiant inexistant?

#### Tableau de bord des moyennes — Binôme

- [ ] Définir les moyennes à présenter : moyenne par matière, moyenne générale et période concernée.
- [ ] Définir et documenter les règles de calcul, notamment les coefficients et les notes manquantes/absences.
- [ ] Afficher à l’élève ses propres moyennes et résultats.
- [ ] Afficher au professeur les indicateurs limités à ses classes ou enseignements.
- [ ] Prévoir une vue d’ensemble pour l’administrateur si elle est retenue.
- [ ] Choisir une représentation graphique adaptée et vérifier les résultats avec un jeu de données connu.
- [ ] Prévoir les états sans notes, sans données et en cas d’erreur.

**Pistes de recherche :** quels indicateurs sont utiles au suivi scolaire? Quel graphique convient aux moyennes et à leur évolution? Comment justifier les règles de calcul?

#### Profil et paramètres — Binôme

- [ ] Permettre à l’utilisateur de consulter et modifier les données de profil autorisées.
- [ ] Permettre le changement de mot de passe avec une vérification appropriée.
- [ ] Empêcher un élève ou un professeur de modifier son rôle ou les droits d’un autre compte.
- [ ] Tester les modifications autorisées et refusées.

### 3.3 Niveau 3 — Avancé

- [ ] Ajouter la réinitialisation du mot de passe par e-mail.
- [ ] Ajouter l’historique détaillé des modifications des notes et/ou une corbeille selon les besoins.
- [ ] Ajouter un journal d’actions (par exemple connexion, saisie/modification de note) sans y enregistrer de mot de passe, jeton ou secret.

## 4. Données et modèle — Binôme

- [ ] Définir les attributs, types, clés et contraintes des entités utiles au projet : `Utilisateur`, `Role`, `Eleve`, `Professeur`, `AnneeScolaire`, `Classe`, `Periode`, `Matiere`, `Enseignement`, `Inscription`, `Evaluation`, `Note` et `HistoriqueNote`.
- [ ] Produire un schéma du modèle avec les relations et cardinalités.
- [ ] Représenter notamment les liens étudiant–inscription–classe, professeur–enseignement–matière, enseignement–évaluation et étudiant–note–évaluation.
- [ ] Définir les règles de conservation et de suppression afin de ne pas perdre l’historique scolaire.
- [ ] Vérifier la cohérence entre le schéma, les migrations, les modèles et les écrans.
- [ ] Fournir un jeu de données de démonstration permettant de vérifier les moyennes et les droits.

## 5. Design d’interface — Binôme

- [ ] Décrire les profils d’élève, de professeur et d’administrateur ainsi que leurs parcours principaux.
- [ ] Organiser les écrans : connexion, liste des étudiants, détail/historique, saisie des notes et tableaux de bord.
- [ ] Définir une identité visuelle et une charte graphique adaptées à une application scolaire.
- [ ] Définir la grille, l’espacement, la hiérarchie typographique et les composants cohérents.
- [ ] Vérifier le contraste, les zones tactiles, les libellés, le focus clavier et les erreurs de formulaire.
- [ ] Dessiner les états des composants (normal, focus, chargement, vide, erreur et succès selon le cas).
- [ ] Produire les maquettes et faire tester les principaux parcours; noter les problèmes et améliorations.

**Pistes de recherche :** persona et parcours utilisateur; organisation du menu et des données; charte graphique; grille, espacement et typographie; contraste et zones tactiles; design system; états d’un composant; outils de maquette et tests avec peu d’utilisateurs.

## 6. Tests, intégration et qualité — Binôme

- [ ] Tester les parcours principaux de l’élève, du professeur et de l’administrateur.
- [ ] Tester la liste et le détail étudiant, l’historique, la saisie des notes et le calcul des moyennes.
- [ ] Tester les refus d’accès, notamment l’accès d’un élève aux résultats d’un autre et d’un professeur aux classes qui ne lui sont pas attribuées.
- [ ] Tester les données invalides, identifiants inexistants et cas sans résultats.
- [ ] Vérifier les migrations et le jeu de données de démonstration.
- [ ] Intégrer le travail de Manda (étudiants) avec celui de Miaro (authentification et rôles).
- [ ] Corriger les erreurs constatées et signaler clairement les limites qui restent ouvertes.

## 7. Livrables de l’école — Binôme

- [ ] Dépôt Git avec un README expliquant le contexte, l’installation et l’utilisation.
- [ ] Script SQL ou migrations du schéma et jeu de données de démonstration.
- [ ] Schéma du modèle de données.
- [ ] Maquettes de l’interface.
- [ ] Application fonctionnelle correspondant au niveau annoncé.
- [ ] Note de recherche : réponses de 3 à 5 lignes par piste retenue avec les sources consultées.
- [ ] Justification des choix techniques et sources des valeurs chiffrées.
- [ ] Liste claire des points non résolus et répartition des tâches du binôme.

## 8. Démonstration attendue — Binôme

- [ ] Se connecter avec un compte élève et afficher ses moyennes et ses notes.
- [ ] Présenter la liste des étudiants et ouvrir le détail avec historique.
- [ ] Se connecter avec un compte professeur et saisir ou modifier une note d’un enseignement autorisé.
- [ ] Montrer qu’un élève ne peut pas consulter les résultats d’un autre étudiant.
- [ ] Montrer qu’un professeur ne peut pas gérer une classe ou un enseignement qui ne lui appartient pas.
- [ ] Afficher le tableau de bord des moyennes et expliquer le calcul d’un indicateur.
- [ ] Présenter les choix techniques et les sources consultées; chaque membre présente une partie et sait expliquer l’ensemble.

## Références du dépôt

- Architecture et conventions : [AGENTS.md](./AGENTS.md) et [README.md](./README.md).
- Règles de sécurité : [SECURITY.md](./SECURITY.md).
- Le schéma SQL est défini dans [schema.sql](./sql/schema.sql); les données de démonstration sont dans [seed.sql](./sql/seed.sql).
