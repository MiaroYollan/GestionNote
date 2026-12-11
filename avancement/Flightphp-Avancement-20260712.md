# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | MiaroYollan |
| ETU 1 (numéro étudiant du membre 1) | ETU004304 |
| Membre 2 (nom, prénom) | Omerta2005 |
| ETU 2 (numéro étudiant du membre 2) | ETU004180 |
| Contexte choisi (gargote, papeterie, autre) | Ecole |
| Nom du projet | GestionNote |
| Adresse du dépôt Git | https://github.com/MiaroYollan/GestionNote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 6/12/2026 |
| 2 | Environnement installé | Terminé | 6/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 6/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | 7/12/2026 |
| 5 | Modèle de données et base SQLite | En cours | 7/12/2026 |
| 6 | Première entité de bout en bout (élèves) | Terminé | 7/12/2026 |
| 7 | Authentification et rôles | Terminé | 6/12/2026 |
| 8 | Maquettes et retours visuels | Bloqué | 7/12/2026 |
| 9 | Jalon de fin de séance | Terminé | 7/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Chacun doir faire ca part dans sa branche et a chaque etape fini on merge dans le main

**Difficultés rencontrées :** Resolution des conflits

---

## Étape 2 : Environnement

- [x] PHP installé (version : PHP 8.5.4)
- [x] Composer installé (version : Composer version 2.9.5)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Nous avons utiliser php mais non twig pour la vue, alors nous avons les fichiers de configuration de fligh pour utiliser php

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

- Le navigateur recoit une requete par url
- La route recoit l'url et le dirige vers le controller qui va effectuer la requete(en base(ou non))
- Le controller redirige vers la page ou il y aura la reponse

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir l'accueil | Oui | Oui | Oui | Oui |
| Voir les notes | Non | Les siennes | Ses élèves | Toutes |
| Saisir des notes | Non | Non | Ses matières | Toutes |
| Gérer les élèves et les classes | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | Pour qu'un mot de passe soit en securite il faut faire un hachage de mdp | Mr Rojo |
| Session ou jeton : quelle différence ? | Une session conserve les informations côté serveur et transmet un identifiant au client. Un jeton est transmis au client et permet au serveur de vérifier son authenticité | jream.com |
| Authentification et autorisation : quelle différence ? | L’authentification permet de vérifier l’identité d’un utilisateur ou d’un service, tandis que l’autorisation détermine ses droits d’accès. Les autorisations doivent être vérifiées côté serveur | onelogin.com |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Une route est un chemin (URL) permettant d'accéder à une ressource ou à une fonctionnalité de l'application, si une adresse n'existe pas le serveur doit retourner une erreur 404 Not Found | Mr Rojo |
| Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? | Pagination côté serveur, pour trier et filtrer sans tout charger : envoyer les critères au serveur dans la requête | MrRojo |
| En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ? | Le problème N+1 se produit lorsqu'une application effectue une requête SQL pour récupérer une liste, puis une requête supplémentaire pour chaque élément afin de récupérer ses relations, l'API doit retourner une erreur 404 Not Found pour indiquer que la ressource demandée n'existe pas | ChatGPT |
| Où valider les données ? Comment éviter le double envoi ? | Il faut valider les données à deux niveaux : coté client et cote serveur, pour eviter le double envoie, utiliser une clé d'idempotence côté serveur pour empêcher la création de doublons | Mr Rojo |
| Suppression logique ou définitive ? Que devient une donnée liée ? | Supression logique, les donner liees reste avec les  | ChatGPT |
| Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ? | les notes en dessous de la moyenne sont indique par une barre de progression rouge tandis que ceux au dessus de la moyenne sont indique jaune ou verte. Tous donnees dans le site suit ce code couleur | ChatGPT |
| Quelles modifications demandent une vérification supplémentaire ? | le modification de note, de classe ou d'information d'eleve | ChatGPT |
| Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail
technique ? | Afficher un message comprehensible pour l'utilisateur sans exposer des requettes SQL | Mr Rojo |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Nous avons créé les tables des utilisateurs, élèves, professeurs, classes, matières et notes. Les clés étrangères relient les données et les contraintes évitent les doublons et valeurs invalides. Les élèves et comptes sont supprimés logiquement pour garder l’historique.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (élèves)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 7/12/2026 | ETU004180 |
| Pagination | [x] | 7/12/2026 | ETU004180 |
| Détail | [x] | 7/12/2026 | ETU004180 |
| Page 404 pour un identifiant inexistant | [x] | 7/12/2026 | ETU004180 |
| Formulaire de création avec validation côté serveur | [x] | 7/12/2026 | ETU004180 |
| Modification | [x] | 7/12/2026 | ETU004180 |
| Suppression avec confirmation | [x] | 7/12/2026 | ETU004180 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

La liste des élèves est paginée côté serveur par dix. La fiche détaillée et les formulaires sont réservés aux administrateurs. La création valide les champs côté serveur, impose le rôle « élève » et stocke uniquement un mot de passe haché. La modification conserve le matricule et l’historique des inscriptions. La suppression est une désactivation logique confirmée sur une page séparée : elle conserve les notes et les inscriptions. Les formulaires qui modifient les données vérifient le jeton CSRF.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 6/12/2026 | ETU004304 |
| Connexion avec mot de passe haché | [x] | 6/12/2026 | ETU004304 |
| Déconnexion | [x] | 6/12/2026 | ETU004304 |
| Protection des pages selon le rôle | [x] | 6/12/2026 | ETU004304 |
| Contrôle des droits sur chaque route | [x] | 7/12/2026 | ETU004304 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Un élève change l'identifiant dans l'adresse pour voir la fiche d'un autre élève : l'accès est refusé (403)

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** 
couleur choisie: nuance de gris sombre et accentuation vert

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 6/12/2026 | 3h | creation du repository/creation de l'environnement de travail/creation de la database/insription/connexion/deonnexion/protection des pages selon les roles | … | La creation du csrf et de la session  |
| 7/12/2026 | 5h | branchement de csrf et des la session au autres pages ,correction de la regle de gestion des notes, ajout des filtres et de pagination pour chaque liste | … | deconnexion sans csrf depuis les pages pas encore a jours |
| 8/12/2026 | 3h | Correction eeeeet finalisation des recherches, filtres et tris | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Faire la conception de la base de donner, gerer l'authentification, les droits des utilisateurs, la securite des routes, l'inscription |
| Membre 2 | Creation des pages admin et eleves incluant les models, controllers et le views. Application de style.css au pages de login et de register |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
