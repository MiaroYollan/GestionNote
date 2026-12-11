# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | MiaroYollan |
| ETU 1 (numéro étudiant du membre 1) | ETU004304 |
| Membre 2 (user git) | Omerta2005 |
| ETU 2 (numéro étudiant du membre 2) | ETU004180 |
| Contexte choisi (gargote, papeterie, autre) | GestionNote |
| Nom du projet | GestionNote |
| Adresse du dépôt Git | https://github.com/MiaroYollan/GestionNote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | À faire | … |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | Terminé | 06/12/2026 |
| 6 | Jalon de la partie 1 | Terminé | 06/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU004304 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU004304 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU004304 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU004304 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU004304 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU004304 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU004304 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 min, pour réduire au minimum la durée pendant laquelle un jeton intercepté pourrait être utilisé; le lien doit être ouvert immédiatement
- Jeton stocké en clair ou haché, avec la raison : haché avec SHA-256 en base, afin qu'un accès à la base ne révèle pas directement un jeton utilisable
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé; en développement, le lien s'affiche sur la page, sans e-mail réel ni fichier de log

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Pour que les personne malvaillante ne puisse pas intercepter le jeton et s'en servir

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | … | … |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU004304 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU004304 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | ETU004304 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU004304 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU004304 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU004304 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU004304 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Échec de connexion | Repérer les tentatives d'accès non autorisées |
| Suppression logique ou définitive | Garder une trace des retraits d'élèves, matières, classes ou comptes |
| Changement de rôle | Tracer les changements de privilèges |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| … | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | refusé avec le message "Ce lien est invalide, expiré ou a déjà été utilisé." |
| Jeton de réinitialisation déjà utilisé | Refusé | "Ce lien est invalide, expiré ou a déjà été utilisé." |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | "Si cette adresse est associée à un compte, utilisez le lien de démonstration ci-dessous." |
| Plusieurs demandes rapprochées | Limite appliquée |  |
| Accès au journal avec un compte non administrateur | Refus (403) | Visiteur non connecté redirigé vers `/login` ; si il n'est pas admin Erreur 403 Accès refusé |
| Changement de statut non autorisé par un utilisateur | Refus |  |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Creation du jeton ainsi que son expiration | copilot | comment creer le jeton et l'integrer avec le mot de passe oublie | demande de reinitialisation et on ne change pas directement le mdp mais on attend quelque minute et ca ne marche pas | Lien de démonstration affiché directement sur la page durée de validité 1 min |
| Journal des actions sensibles | Copilot |enregistrer les événements sensibles et permettre leur consultation par l'administrateur | Relecture des fichiers ; tests | Table/trigger et écran admin |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 2h30 | Mot de passe oublie; Vérification de l'adresse e-mail; Journal des actions sensibles; Historique des changements de statut des commandes; Tests de sécurité de la partie 1 |  | changement de statut |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
