# CAHIER DE TEST — NSIA CAC Manager

| Champ | Valeur |
|---|---|
| **Projet** | NSIA CAC Manager |
| **Version** | 1.0 |
| **Date** | 19/05/2026 |
| **Auteur** | Blaise Mickael |
| **Environnement** | Local — XAMPP / Laravel 12 / MySQL |
| **URL** | http://localhost:8080/cac-app/public |

---

## TABLE DES MATIÈRES

1. [Contexte et objectifs](#1-contexte-et-objectifs)
2. [Environnement de test](#2-environnement-de-test)
3. [Comptes de test](#3-comptes-de-test)
4. [Module AUTH — Authentification](#4-module-auth--authentification)
5. [Module AUDIT — Gestion des audits](#5-module-audit--gestion-des-audits)
6. [Module BESOIN — Gestion des besoins](#6-module-besoin--gestion-des-besoins)
7. [Module EVIDENCE — Évidences et validations](#7-module-evidence--évidences-et-validations)
8. [Module OBSERVATION — Observations](#8-module-observation--observations)
9. [Module RAPPORT — Rapports d'audit](#9-module-rapport--rapports-daudit)
10. [Module ADMIN — Administration](#10-module-admin--administration)
11. [Workflow complet — Scénarios de bout en bout](#11-workflow-complet--scénarios-de-bout-en-bout)
12. [Tests de sécurité et permissions](#12-tests-de-sécurité-et-permissions)
13. [Matrice de couverture](#13-matrice-de-couverture)
14. [Légende et conventions](#14-légende-et-conventions)

---

## 1. Contexte et objectifs

### 1.1 Objectif du cahier de test

Ce document décrit l'ensemble des cas de test à exécuter pour valider le bon fonctionnement de l'application **NSIA CAC Manager** avant sa mise en production.

### 1.2 Périmètre

L'application gère le cycle de vie complet d'un audit informatique :
- Authentification et gestion des accès (5 rôles)
- Création et suivi des audits par période et filiale
- Collecte d'évidences versionnées avec validation multi-niveaux
- Observations et rapports finaux par les commissaires aux comptes (CAC)
- Administration des utilisateurs et référentiels

### 1.3 Types de tests couverts

| Type | Description |
|---|---|
| **Fonctionnel** | Vérification des fonctionnalités métier |
| **Autorisation** | Vérification des permissions par rôle |
| **Validation** | Vérification des règles de saisie |
| **Workflow** | Vérification des transitions de statuts |
| **Bout en bout** | Scénarios complets de A à Z |
| **Cas limites** | Comportements aux frontières des règles |

---

## 2. Environnement de test

### 2.1 Prérequis techniques

- XAMPP avec PHP 8.2+ et MySQL 8.0+
- Composer et npm installés
- Application démarrée sur `http://localhost:8080/cac-app/public`
- Base de données `cac_app` créée et migrée

### 2.2 Mise en place

```bash
# Installation des dépendances
composer install
npm install

# Migration et seeders
php artisan migrate:fresh --seed

# Build frontend
npm run build

# Démarrage serveur
php artisan serve --port=8080
```

### 2.3 Réinitialisation entre scénarios

```bash
php artisan migrate:fresh --seed
```

---

## 3. Comptes de test

Les comptes suivants sont créés par les seeders. Mot de passe : **`password`**

| ID | Email | Rôle | Filiale / Cabinet |
|---|---|---|---|
| U01 | admin@cac-app.test | admin_it | — |
| U02 | gestionnaire@cac-app.test | gestionnaire_audit | — |
| U03 | auditeur@cac-app.test | auditeur_it | — |
| U04 | it.ci@cac-app.test | it_filiale | NSIA Côte d'Ivoire |
| U05 | cac@deloitte.test | cac | DELOITTE |

### Données de référence

| Entité | Valeur |
|---|---|
| Période | 2025 — Côte d'Ivoire |
| Filiale | NSIA Côte d'Ivoire (NSIA-CI) |
| Cabinet CAC | DELOITTE |
| Référence audit | AUD-2025-CI-001 |

---

## 4. MODULE AUTH — Authentification

### CT-AUTH-01 — Connexion avec identifiants valides

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-01 |
| **Module** | Authentification |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** L'utilisateur `admin@cac-app.test` existe dans la base.

**Étapes :**
1. Accéder à `http://localhost:8080/cac-app/public/login`
2. Saisir l'email : `admin@cac-app.test`
3. Saisir le mot de passe : `password`
4. Cliquer sur **Se connecter**

**Résultat attendu :** Redirection vers le tableau de bord. Le nom de l'utilisateur est affiché dans la barre de navigation.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUTH-02 — Connexion avec mot de passe incorrect

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-02 |
| **Module** | Authentification |
| **Priorité** | Haute |
| **Type** | Validation |

**Préconditions :** Aucune.

**Étapes :**
1. Accéder à la page de connexion
2. Saisir l'email : `admin@cac-app.test`
3. Saisir le mot de passe : `mauvais_mdp`
4. Cliquer sur **Se connecter**

**Résultat attendu :** Message d'erreur affiché : *"Ces identifiants ne correspondent pas à nos enregistrements."*. L'utilisateur reste sur la page de connexion.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUTH-03 — Connexion avec email inexistant

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-03 |
| **Module** | Authentification |
| **Priorité** | Moyenne |
| **Type** | Validation |

**Étapes :**
1. Accéder à la page de connexion
2. Saisir l'email : `inconnu@test.com`
3. Saisir le mot de passe : `password`
4. Cliquer sur **Se connecter**

**Résultat attendu :** Message d'erreur générique (ne pas révéler si l'email existe ou non).

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUTH-04 — Verrouillage après tentatives répétées

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-04 |
| **Module** | Authentification |
| **Priorité** | Haute |
| **Type** | Sécurité |

**Étapes :**
1. Tenter la connexion 6 fois avec un mauvais mot de passe pour le même compte

**Résultat attendu :** À la 6ème tentative, message indiquant que le compte est verrouillé temporairement (rate limiting : 5 tentatives / minute).

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUTH-05 — Déconnexion

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-05 |
| **Module** | Authentification |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Être connecté en tant que `admin@cac-app.test`.

**Étapes :**
1. Cliquer sur le menu utilisateur (coin supérieur droit)
2. Cliquer sur **Se déconnecter**

**Résultat attendu :** Redirection vers la page de connexion. L'accès au dashboard est refusé (redirection vers login).

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUTH-06 — Accès refusé sans authentification

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-06 |
| **Module** | Authentification |
| **Priorité** | Haute |
| **Type** | Sécurité |

**Étapes :**
1. Sans être connecté, accéder directement à `http://localhost:8080/cac-app/public/dashboard`

**Résultat attendu :** Redirection automatique vers `/login`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUTH-07 — Connexion Microsoft Azure (SSO)

| Champ | Valeur |
|---|---|
| **ID** | CT-AUTH-07 |
| **Module** | Authentification |
| **Priorité** | Moyenne |
| **Type** | Fonctionnel |

**Préconditions :** Credentials Microsoft configurés dans `.env`.

**Étapes :**
1. Accéder à la page de connexion
2. Cliquer sur **Se connecter avec Microsoft**
3. S'authentifier avec un compte Microsoft valide

**Résultat attendu :** Redirection vers le tableau de bord. L'utilisateur est créé ou retrouvé par email.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 5. MODULE AUDIT — Gestion des audits

### CT-AUD-01 — Création d'un audit (rôle gestionnaire)

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-01 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Connecté en tant que `gestionnaire@cac-app.test`. Une période et une filiale existent.

**Étapes :**
1. Accéder à `/audits`
2. Cliquer sur **Nouvel audit**
3. Sélectionner la période *2025 — Côte d'Ivoire*
4. Sélectionner la filiale *NSIA Côte d'Ivoire*
5. Sélectionner l'équipe CAC *DELOITTE*
6. Saisir une description : *"Audit infrastructure 2025"*
7. Cliquer sur **Créer**

**Résultat attendu :**
- L'audit est créé avec le statut `en_preparation`
- Une référence est générée automatiquement (ex : `AUD-2025-CI-001`)
- L'audit apparaît dans la liste

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-02 — Création d'audit interdite pour IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-02 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Préconditions :** Connecté en tant que `it.ci@cac-app.test` (rôle `it_filiale`).

**Étapes :**
1. Accéder à `/audits`
2. Vérifier la présence du bouton **Nouvel audit**

**Résultat attendu :** Le bouton **Nouvel audit** est absent. Si l'URL `/audits` (POST) est appelée directement, une erreur 403 est retournée.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-03 — Création d'audit interdite pour CAC

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-03 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Préconditions :** Connecté en tant que `cac@deloitte.test`.

**Étapes :**
1. Tenter de créer un audit via POST `/audits`

**Résultat attendu :** Erreur 403 Forbidden.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-04 — Unicité audit par filiale et période

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-04 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Validation / Cas limite |

**Préconditions :** Un audit existe pour NSIA-CI / Période 2025.

**Étapes :**
1. Connecté en tant que gestionnaire
2. Tenter de créer un second audit pour la même filiale et la même période

**Résultat attendu :** Message d'erreur : *"Un audit existe déjà pour cette filiale sur cette période."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-05 — Clôture d'un audit approuvé

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-05 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Workflow |

**Préconditions :** Un audit est au statut `approuve`.

**Étapes :**
1. Connecté en tant que gestionnaire
2. Accéder au détail de l'audit
3. Cliquer sur **Clôturer**
4. Confirmer l'action

**Résultat attendu :** L'audit passe au statut `cloture`. Aucune modification n'est possible (lecture seule).

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-06 — Clôture impossible pour un audit en_preparation

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-06 |
| **Module** | Audit |
| **Priorité** | Moyenne |
| **Type** | Workflow / Cas limite |

**Préconditions :** Un audit est au statut `en_preparation`.

**Étapes :**
1. Connecté en tant que gestionnaire
2. Tenter de clôturer l'audit

**Résultat attendu :** Le bouton **Clôturer** est absent ou une erreur 403/422 est retournée.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-07 — Ré-audit après non-conformité

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-07 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Workflow |

**Préconditions :** Un audit est au statut `non_conforme`.

**Étapes :**
1. Connecté en tant que gestionnaire
2. Accéder au détail de l'audit
3. Cliquer sur **Lancer un ré-audit**
4. Confirmer

**Résultat attendu :**
- Un nouvel audit est créé avec la référence suffixée `-R1` (ex : `AUD-2025-CI-001-R1`)
- Le type est `correctif`
- Le statut est `en_preparation`
- Le lien `id_audit_origine` pointe vers l'audit parent
- Les besoins sont copiés depuis l'audit parent

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-08 — Ré-audit impossible pour un audit conforme

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-08 |
| **Module** | Audit |
| **Priorité** | Moyenne |
| **Type** | Cas limite |

**Préconditions :** Un audit est au statut `approuve`.

**Étapes :**
1. Tenter de lancer un ré-audit sur cet audit

**Résultat attendu :** Erreur 403 ou bouton absent.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-09 — Filtrage des audits par rôle IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-09 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Autorisation / Scope |

**Préconditions :** L'utilisateur `it.ci@cac-app.test` est affecté à la filiale NSIA-CI. Un audit existe pour NSIA-Sénégal.

**Étapes :**
1. Connecté en tant que `it.ci@cac-app.test`
2. Accéder à `/audits`

**Résultat attendu :** Seuls les audits de la filiale NSIA-CI sont visibles. L'audit de NSIA-Sénégal n'apparaît pas.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-10 — Transition automatique en_preparation → en_validation

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-10 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Workflow automatique |

**Préconditions :** Un audit est au statut `en_preparation` avec au moins un besoin et une évidence uploadée.

**Étapes :**
1. Connecté en tant que `it.ci@cac-app.test`
2. Soumettre la première évidence d'un besoin

**Résultat attendu :** L'audit passe automatiquement au statut `en_validation`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-AUD-11 — Transition automatique en_validation → publie_cac

| Champ | Valeur |
|---|---|
| **ID** | CT-AUD-11 |
| **Module** | Audit |
| **Priorité** | Haute |
| **Type** | Workflow automatique |

**Préconditions :** Audit au statut `en_validation`. Tous les besoins ont une évidence soumise en attente de validation.

**Étapes :**
1. Connecté en tant que `auditeur@cac-app.test`
2. Valider la dernière évidence en attente

**Résultat attendu :** L'audit passe automatiquement au statut `publie_cac`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 6. MODULE BESOIN — Gestion des besoins

### CT-BES-01 — Création d'un besoin par le CAC

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-01 |
| **Module** | Besoin |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Connecté en tant que `cac@deloitte.test`. Un audit est au statut `en_preparation` ou `en_validation`.

**Étapes :**
1. Accéder au détail de l'audit
2. Cliquer sur **Ajouter un besoin**
3. Remplir :
   - Intitulé : *"Politique de Sécurité des SI (PSSI)"*
   - Description : *"Fournir la PSSI signée par la direction"*
   - Date d'échéance : *(date future)*
   - Responsable IT : *Jean YAO*
4. Cliquer sur **Créer**

**Résultat attendu :**
- Le besoin est créé avec la référence `B-001`
- Le statut est `brouillon`
- Il apparaît dans la liste des besoins de l'audit

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-BES-02 — Création de besoin interdite pour IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-02 |
| **Module** | Besoin |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Préconditions :** Connecté en tant que `it.ci@cac-app.test`.

**Étapes :**
1. Tenter de créer un besoin via POST `/besoins`

**Résultat attendu :** Erreur 403 Forbidden.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-BES-03 — Intitulé besoin requis

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-03 |
| **Module** | Besoin |
| **Priorité** | Moyenne |
| **Type** | Validation |

**Étapes :**
1. Connecté en tant que CAC
2. Tenter de créer un besoin sans saisir d'intitulé

**Résultat attendu :** Message d'erreur : *"L'intitulé est obligatoire."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-BES-04 — Intitulé besoin trop long

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-04 |
| **Module** | Besoin |
| **Priorité** | Basse |
| **Type** | Validation |

**Étapes :**
1. Connecté en tant que CAC
2. Saisir un intitulé de 256 caractères (limite = 255)

**Résultat attendu :** Message d'erreur de validation sur le champ intitulé.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-BES-05 — Génération automatique de la référence besoin

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-05 |
| **Module** | Besoin |
| **Priorité** | Moyenne |
| **Type** | Fonctionnel |

**Préconditions :** Aucun besoin n'existe sur l'audit.

**Étapes :**
1. Créer 3 besoins successifs sur le même audit

**Résultat attendu :** Les références sont `B-001`, `B-002`, `B-003`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-BES-06 — Modification de besoin par son créateur CAC

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-06 |
| **Module** | Besoin |
| **Priorité** | Moyenne |
| **Type** | Fonctionnel / Autorisation |

**Préconditions :** Le besoin est au statut `brouillon` et n'est pas verrouillé.

**Étapes :**
1. Connecté en tant que CAC créateur du besoin
2. Modifier l'intitulé du besoin

**Résultat attendu :** La modification est sauvegardée.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-BES-07 — Modification de besoin interdite pour un autre CAC

| Champ | Valeur |
|---|---|
| **ID** | CT-BES-07 |
| **Module** | Besoin |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Préconditions :** Le besoin a été créé par `cac@deloitte.test`. Un second utilisateur CAC différent tente la modification.

**Étapes :**
1. Connecté en tant que CAC différent
2. Tenter PATCH `/besoins/{id}`

**Résultat attendu :** Erreur 403 Forbidden.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 7. MODULE EVIDENCE — Évidences et validations

### CT-EVI-01 — Upload d'une évidence par IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-01 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Connecté en tant que `it.ci@cac-app.test`. Un besoin existe sur l'audit.

**Étapes :**
1. Accéder au détail du besoin
2. Cliquer sur **Uploader une évidence**
3. Sélectionner un fichier PDF valide (< 50 Mo)
4. Saisir un titre : *"PSSI 2025 v1"*
5. Cliquer sur **Envoyer**

**Résultat attendu :**
- L'évidence est créée avec le statut `brouillon`
- Version = 1, `is_active` = true
- Le checksum SHA256 est calculé et stocké

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-02 — Upload interdit pour le CAC

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-02 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Étapes :**
1. Connecté en tant que `cac@deloitte.test`
2. Tenter d'uploader une évidence

**Résultat attendu :** Erreur 403 Forbidden.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-03 — Upload d'un fichier trop volumineux

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-03 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Validation |

**Étapes :**
1. Connecté en tant que IT Filiale
2. Tenter d'uploader un fichier de plus de 50 Mo

**Résultat attendu :** Message d'erreur : *"Le fichier ne doit pas dépasser 50 Mo."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-04 — Upload d'un format non autorisé

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-04 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Validation / Sécurité |

**Étapes :**
1. Connecté en tant que IT Filiale
2. Tenter d'uploader un fichier `.exe`, `.php` ou `.zip`

**Résultat attendu :** Message d'erreur : *"Ce type de fichier n'est pas autorisé."* Les formats autorisés sont : pdf, docx, doc, xlsx, xls, png, jpg, jpeg, csv, txt.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-05 — Versioning : nouvelle version désactive l'ancienne

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-05 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Fonctionnel / Cas limite |

**Préconditions :** Une évidence v1 est déjà uploadée sur le besoin.

**Étapes :**
1. Connecté en tant que IT Filiale
2. Uploader un second fichier sur le même besoin

**Résultat attendu :**
- L'évidence v1 passe à `is_active = false`
- La nouvelle évidence a `version = 2`, `is_active = true`, statut `brouillon`
- Les deux versions sont visibles dans l'historique

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-06 — Soumission d'une évidence

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-06 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Workflow |

**Préconditions :** Une évidence au statut `brouillon` existe.

**Étapes :**
1. Connecté en tant que IT Filiale
2. Cliquer sur **Soumettre** pour l'évidence

**Résultat attendu :** Le statut de l'évidence passe à `soumise`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-07 — Soumission impossible d'une évidence déjà soumise

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-07 |
| **Module** | Évidence |
| **Priorité** | Moyenne |
| **Type** | Cas limite |

**Préconditions :** Une évidence est déjà au statut `soumise`.

**Étapes :**
1. Tenter de soumettre à nouveau la même évidence

**Résultat attendu :** Erreur 422 ou message d'erreur métier.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-08 — Validation d'une évidence par l'Auditeur IT

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-08 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Une évidence est au statut `soumise`. L'auditeur n'est pas l'uploader.

**Étapes :**
1. Connecté en tant que `auditeur@cac-app.test`
2. Accéder à l'évidence
3. Cliquer sur **Valider**
4. Ajouter un commentaire optionnel : *"Document conforme."*
5. Confirmer

**Résultat attendu :**
- Statut évidence → `validee`
- Une entrée est créée dans `validations` avec `decision = 'valide'`
- L'évidence devient immuable (read-only)

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-09 — ANTI-AUTO-VALIDATION : l'uploader ne peut pas valider sa propre évidence

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-09 |
| **Module** | Évidence |
| **Priorité** | Critique |
| **Type** | Sécurité / Règle métier |

**Préconditions :** L'utilisateur `auditeur@cac-app.test` a uploadé une évidence lui-même (cas de test).

**Étapes :**
1. Connecté en tant qu'auditeur
2. Tenter de valider une évidence qu'il a lui-même uploadée

**Résultat attendu :** Erreur 403 avec message *"Vous ne pouvez pas valider votre propre évidence."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-10 — Rejet d'une évidence avec commentaire

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-10 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Une évidence est au statut `soumise`.

**Étapes :**
1. Connecté en tant que `auditeur@cac-app.test`
2. Cliquer sur **Rejeter**
3. Saisir le commentaire : *"Document non signé par la direction."*
4. Confirmer

**Résultat attendu :**
- Statut évidence → `rejetee`
- Une entrée est créée dans `validations` avec `decision = 'refuse'` et le commentaire
- L'IT Filiale peut uploader une nouvelle version

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-11 — Rejet sans commentaire : interdit

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-11 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Validation |

**Étapes :**
1. Connecté en tant qu'auditeur
2. Tenter de rejeter une évidence sans saisir de commentaire

**Résultat attendu :** Message d'erreur : *"Un commentaire est obligatoire en cas de rejet."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-12 — Rejet avec commentaire trop court (< 5 caractères)

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-12 |
| **Module** | Évidence |
| **Priorité** | Moyenne |
| **Type** | Validation |

**Étapes :**
1. Tenter de rejeter avec le commentaire `"Non"` (3 caractères)

**Résultat attendu :** Message d'erreur : *"Le commentaire doit contenir au moins 5 caractères."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-13 — Téléchargement d'une évidence

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-13 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Une évidence validée existe. Connecté en tant qu'auditeur ou gestionnaire.

**Étapes :**
1. Accéder au détail du besoin
2. Cliquer sur **Télécharger** sur l'évidence

**Résultat attendu :** Le fichier est téléchargé avec son nom d'origine.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-14 — CAC ne voit pas les évidences avant publication

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-14 |
| **Module** | Évidence |
| **Priorité** | Critique |
| **Type** | Autorisation / Confidentialité |

**Préconditions :** L'audit est au statut `en_preparation` ou `en_validation`.

**Étapes :**
1. Connecté en tant que `cac@deloitte.test`
2. Accéder au détail de l'audit

**Résultat attendu :** Les évidences ne sont pas accessibles (`evidences_hidden = true`). Le téléchargement retourne une erreur 403.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-15 — CAC voit les évidences après publication

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-15 |
| **Module** | Évidence |
| **Priorité** | Critique |
| **Type** | Autorisation |

**Préconditions :** L'audit est au statut `publie_cac`. Le CAC est membre de l'équipe.

**Étapes :**
1. Connecté en tant que `cac@deloitte.test`
2. Accéder au détail de l'audit
3. Cliquer sur **Télécharger** une évidence validée

**Résultat attendu :** Le fichier est téléchargé avec succès.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-EVI-16 — Validation immuable : impossible de modifier une validation

| Champ | Valeur |
|---|---|
| **ID** | CT-EVI-16 |
| **Module** | Évidence |
| **Priorité** | Haute |
| **Type** | Sécurité / Audit trail |

**Étapes :**
1. Tenter de modifier ou supprimer une entrée de validation via l'API

**Résultat attendu :** Exception / Erreur 500 avec message *"Les validations sont immuables."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 8. MODULE OBSERVATION — Observations

### CT-OBS-01 — Création d'une observation par le CAC

| Champ | Valeur |
|---|---|
| **ID** | CT-OBS-01 |
| **Module** | Observation |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Connecté en tant que `cac@deloitte.test`. L'audit est au statut `publie_cac`.

**Étapes :**
1. Accéder au détail de l'audit
2. Cliquer sur **Ajouter une observation**
3. Remplir :
   - Type : `non_conformite`
   - Niveau de risque : `critique`
   - Titre : *"PCA non testé depuis 2 ans"*
   - Description : *"Aucun test de continuité n'a été réalisé."*
4. Cliquer sur **Créer**

**Résultat attendu :** L'observation est créée avec le statut `ouverte`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-OBS-02 — Type d'observation invalide

| Champ | Valeur |
|---|---|
| **ID** | CT-OBS-02 |
| **Module** | Observation |
| **Priorité** | Moyenne |
| **Type** | Validation |

**Étapes :**
1. Tenter de créer une observation avec `type_observation = "inconnu"`

**Résultat attendu :** Erreur de validation 422.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-OBS-03 — Mise à jour du suivi par IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-OBS-03 |
| **Module** | Observation |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Une observation est au statut `ouverte`.

**Étapes :**
1. Connecté en tant que `it.ci@cac-app.test`
2. Accéder à l'observation
3. Mettre à jour le statut de suivi à `en_cours`
4. Saisir l'action corrective

**Résultat attendu :** Le statut de suivi passe à `en_cours`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-OBS-04 — Suppression d'observation interdite pour IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-OBS-04 |
| **Module** | Observation |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Étapes :**
1. Connecté en tant que `it.ci@cac-app.test`
2. Tenter DELETE `/observations/{id}`

**Résultat attendu :** Erreur 403 Forbidden.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-OBS-05 — Observation impossible sur audit clôturé

| Champ | Valeur |
|---|---|
| **ID** | CT-OBS-05 |
| **Module** | Observation |
| **Priorité** | Haute |
| **Type** | Cas limite |

**Préconditions :** L'audit est au statut `cloture`.

**Étapes :**
1. Tenter de créer ou modifier une observation sur cet audit

**Résultat attendu :** Erreur 403 — l'audit est en lecture seule.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 9. MODULE RAPPORT — Rapports d'audit

### CT-RAP-01 — Génération d'un rapport de mi-parcours

| Champ | Valeur |
|---|---|
| **ID** | CT-RAP-01 |
| **Module** | Rapport |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Connecté en tant que `cac@deloitte.test`. Audit au statut `publie_cac`.

**Étapes :**
1. Accéder au détail de l'audit
2. Cliquer sur **Générer un rapport**
3. Choisir le type : *Mi-Parcours*
4. Remplir le titre et le contenu
5. Cliquer sur **Créer**

**Résultat attendu :** Le rapport est créé. Le statut de l'audit **ne change pas**.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-RAP-02 — Génération du rapport final conforme

| Champ | Valeur |
|---|---|
| **ID** | CT-RAP-02 |
| **Module** | Rapport |
| **Priorité** | Haute |
| **Type** | Workflow |

**Préconditions :** Audit au statut `publie_cac`. Aucun rapport final existant.

**Étapes :**
1. Connecté en tant que CAC
2. Générer un rapport final avec `conclusion = conforme`

**Résultat attendu :** L'audit passe au statut `approuve`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-RAP-03 — Génération du rapport final non conforme

| Champ | Valeur |
|---|---|
| **ID** | CT-RAP-03 |
| **Module** | Rapport |
| **Priorité** | Haute |
| **Type** | Workflow |

**Préconditions :** Audit au statut `publie_cac`.

**Étapes :**
1. Connecté en tant que CAC
2. Générer un rapport final avec `conclusion = non_conforme`

**Résultat attendu :** L'audit passe au statut `non_conforme`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-RAP-04 — Unicité du rapport final

| Champ | Valeur |
|---|---|
| **ID** | CT-RAP-04 |
| **Module** | Rapport |
| **Priorité** | Haute |
| **Type** | Cas limite |

**Préconditions :** Un rapport final existe déjà sur l'audit.

**Étapes :**
1. Connecté en tant que CAC
2. Tenter de créer un second rapport final

**Résultat attendu :** Erreur 422 — *"Un rapport final existe déjà pour cet audit."*

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-RAP-05 — Rapport impossible par CAC hors équipe

| Champ | Valeur |
|---|---|
| **ID** | CT-RAP-05 |
| **Module** | Rapport |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Préconditions :** Un second utilisateur CAC n'appartenant pas à l'équipe de l'audit.

**Étapes :**
1. Connecté en tant que CAC hors équipe
2. Tenter de générer un rapport sur l'audit

**Résultat attendu :** Erreur 403 Forbidden.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-RAP-06 — Rapport impossible avant publication

| Champ | Valeur |
|---|---|
| **ID** | CT-RAP-06 |
| **Module** | Rapport |
| **Priorité** | Haute |
| **Type** | Autorisation / Workflow |

**Préconditions :** Audit au statut `en_preparation` ou `en_validation`.

**Étapes :**
1. Connecté en tant que CAC membre de l'équipe
2. Tenter de générer un rapport

**Résultat attendu :** Erreur 403 — l'audit n'est pas encore publié.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 10. MODULE ADMIN — Administration

### CT-ADM-01 — Création d'un utilisateur

| Champ | Valeur |
|---|---|
| **ID** | CT-ADM-01 |
| **Module** | Administration |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Préconditions :** Connecté en tant que `admin@cac-app.test`.

**Étapes :**
1. Accéder à `/admin/users`
2. Cliquer sur **Nouvel utilisateur**
3. Remplir nom, prénom, email, mot de passe
4. Assigner le rôle `it_filiale`
5. Affecter la filiale NSIA-CI
6. Cliquer sur **Créer**

**Résultat attendu :** L'utilisateur est créé et visible dans la liste.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-ADM-02 — Suspension d'un utilisateur

| Champ | Valeur |
|---|---|
| **ID** | CT-ADM-02 |
| **Module** | Administration |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Étapes :**
1. Connecté en tant qu'admin
2. Accéder à la liste des utilisateurs
3. Suspendre l'utilisateur `it.ci@cac-app.test`

**Résultat attendu :** L'utilisateur ne peut plus se connecter (`statut_compte = suspendu`).

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-ADM-03 — Accès admin interdit pour IT Filiale

| Champ | Valeur |
|---|---|
| **ID** | CT-ADM-03 |
| **Module** | Administration |
| **Priorité** | Haute |
| **Type** | Autorisation |

**Étapes :**
1. Connecté en tant que `it.ci@cac-app.test`
2. Accéder directement à `/admin/users`

**Résultat attendu :** Redirection ou erreur 403.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-ADM-04 — Création d'une période d'audit

| Champ | Valeur |
|---|---|
| **ID** | CT-ADM-04 |
| **Module** | Administration |
| **Priorité** | Haute |
| **Type** | Fonctionnel |

**Étapes :**
1. Connecté en tant qu'admin
2. Accéder à `/admin/periodes`
3. Créer la période *"2026 — Côte d'Ivoire"*

**Résultat attendu :** La période est créée avec le statut `preparation`.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-ADM-05 — Consultation des logs d'activité

| Champ | Valeur |
|---|---|
| **ID** | CT-ADM-05 |
| **Module** | Administration |
| **Priorité** | Moyenne |
| **Type** | Fonctionnel |

**Étapes :**
1. Connecté en tant qu'admin
2. Accéder aux logs d'activité

**Résultat attendu :** Toutes les actions (création, modification, validation d'évidences) apparaissent avec l'utilisateur, la date et l'entité concernée.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 11. Workflow complet — Scénarios de bout en bout

### CT-E2E-01 — Workflow conforme (happy path)

| Champ | Valeur |
|---|---|
| **ID** | CT-E2E-01 |
| **Module** | Workflow |
| **Priorité** | Critique |
| **Type** | Bout en bout |
| **Durée estimée** | 30 minutes |

**Préconditions :** Base de données réinitialisée avec seeders.

**Étapes :**

| N° | Acteur | Action | Résultat attendu |
|---|---|---|---|
| 1 | Admin | Créer la période *2026 - CI* | Période en `preparation` |
| 2 | Admin | Créer l'équipe CAC DELOITTE pour CI | Équipe créée |
| 3 | Gestionnaire | Créer l'audit AUD-2026-CI-001 | Audit en `en_preparation` |
| 4 | CAC | Créer le besoin B-001 "PSSI" | Besoin en `brouillon` |
| 5 | CAC | Créer le besoin B-002 "Matrice habilitations" | Besoin en `brouillon` |
| 6 | IT Filiale | Uploader PSSI.pdf sur B-001 | Évidence v1, statut `brouillon` |
| 7 | IT Filiale | Soumettre l'évidence B-001 | Statut → `soumise` ; audit → `en_validation` |
| 8 | Auditeur | Valider l'évidence B-001 | Statut → `validee` |
| 9 | IT Filiale | Uploader Matrice.xlsx sur B-002 | Évidence v1 |
| 10 | IT Filiale | Soumettre l'évidence B-002 | Statut → `soumise` |
| 11 | Auditeur | Valider l'évidence B-002 | Statut → `validee` ; audit → `publie_cac` |
| 12 | CAC | Télécharger les évidences validées | Téléchargement OK |
| 13 | CAC | Créer une observation remarque | Observation en `ouverte` |
| 14 | CAC | Générer rapport final `conforme` | Audit → `approuve` |
| 15 | Gestionnaire | Clôturer l'audit | Audit → `cloture` |

**Résultat attendu :** Toutes les étapes passent sans erreur.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-E2E-02 — Workflow non conforme avec ré-audit

| Champ | Valeur |
|---|---|
| **ID** | CT-E2E-02 |
| **Module** | Workflow |
| **Priorité** | Critique |
| **Type** | Bout en bout |
| **Durée estimée** | 45 minutes |

**Étapes :**

| N° | Acteur | Action | Résultat attendu |
|---|---|---|---|
| 1–11 | Tous | Répéter CT-E2E-01 étapes 1 à 11 | Audit en `publie_cac` |
| 12 | CAC | Créer une non-conformité critique | Observation créée |
| 13 | CAC | Générer rapport final `non_conforme` | Audit → `non_conforme` |
| 14 | Gestionnaire | Lancer un ré-audit | Nouvel audit `AUD-2026-CI-001-R1` en `en_preparation` |
| 15 | Tous | Refaire le cycle complet sur le ré-audit | Ré-audit → `approuve` |
| 16 | Gestionnaire | Clôturer le ré-audit | Ré-audit → `cloture` |

**Résultat attendu :** Ré-audit complété avec succès.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-E2E-03 — Workflow avec rejet et re-soumission

| Champ | Valeur |
|---|---|
| **ID** | CT-E2E-03 |
| **Module** | Workflow |
| **Priorité** | Haute |
| **Type** | Bout en bout |

**Étapes :**

| N° | Acteur | Action | Résultat attendu |
|---|---|---|---|
| 1 | IT Filiale | Uploader PSSI_v1.pdf | Évidence v1 |
| 2 | IT Filiale | Soumettre | Statut → `soumise` |
| 3 | Auditeur | Rejeter ("Non signée") | Statut → `rejetee` |
| 4 | IT Filiale | Uploader PSSI_v2_signee.pdf | Évidence v2, v1 → `is_active=false` |
| 5 | IT Filiale | Soumettre v2 | Statut → `soumise` |
| 6 | Auditeur | Valider v2 | Statut → `validee` |

**Résultat attendu :** Historique complet : v1 rejetée, v2 validée.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 12. Tests de sécurité et permissions

### CT-SEC-01 — Matrice des permissions par rôle

Vérifier pour chaque action que les accès sont correctement restreints :

| Action | Admin | Gestionnaire | Auditeur | IT Filiale | CAC |
|---|:---:|:---:|:---:|:---:|:---:|
| Créer audit | ✅ | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| Clôturer audit | ✅ | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| Créer besoin | ✅ | ❌ 403 | ❌ 403 | ❌ 403 | ✅ |
| Uploader évidence | ✅ | ❌ 403 | ❌ 403 | ✅ | ❌ 403 |
| Valider évidence | ✅ | ❌ 403 | ✅ | ❌ 403 | ❌ 403 |
| Rejeter évidence | ✅ | ❌ 403 | ✅ | ❌ 403 | ❌ 403 |
| Créer observation | ✅ | ❌ 403 | ❌ 403 | ❌ 403 | ✅ |
| Générer rapport | ✅ | ❌ 403 | ❌ 403 | ❌ 403 | ✅ |
| Gérer utilisateurs | ✅ | ❌ 403 | ❌ 403 | ❌ 403 | ❌ 403 |

**Statut global :** ☐ Réussi &nbsp; ☐ Partiellement &nbsp; ☐ Échoué

---

### CT-SEC-02 — Injection SQL via les formulaires

**Étapes :**
1. Dans le champ titre d'un besoin, saisir : `'; DROP TABLE besoins; --`
2. Soumettre le formulaire

**Résultat attendu :** La chaîne est stockée telle quelle (en texte) sans exécution SQL.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-SEC-03 — Accès direct aux fichiers du disque private

**Étapes :**
1. Tenter d'accéder directement à un fichier stocké via l'URL (ex : `/storage/evidences/besoin_1/xxx.pdf`)

**Résultat attendu :** Erreur 404 — les fichiers ne sont pas accessibles directement (disque `private`).

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

### CT-SEC-04 — Protection CSRF

**Étapes :**
1. Tenter de soumettre un formulaire POST sans token CSRF

**Résultat attendu :** Erreur 419 — Token CSRF invalide ou expiré.

**Résultat obtenu :** _______________

**Statut :** ☐ Réussi &nbsp; ☐ Échoué &nbsp; ☐ Bloqué

---

## 13. Matrice de couverture

### 13.1 Couverture par module

| Module | Nb cas de test | Automatisés | Manuels |
|---|:---:|:---:|:---:|
| Authentification | 7 | 0 | 7 |
| Audit | 11 | 10* | 1 |
| Besoin | 7 | 4* | 3 |
| Évidence | 16 | 12* | 4 |
| Observation | 5 | 3* | 2 |
| Rapport | 6 | 4* | 2 |
| Administration | 5 | 0 | 5 |
| Workflow E2E | 3 | 2* | 1 |
| Sécurité | 4 | 0 | 4 |
| **TOTAL** | **64** | **35** | **29** |

*\* Tests couverts par `AuditWorkflowTest.php`*

### 13.2 Couverture des transitions de statuts

| Transition | Test | Automatisé |
|---|:---:|:---:|
| en_preparation → en_validation | CT-AUD-10 | ✅ |
| en_validation → publie_cac | CT-AUD-11 | ✅ |
| publie_cac → approuve | CT-RAP-02 | ✅ |
| publie_cac → non_conforme | CT-RAP-03 | ✅ |
| approuve → cloture | CT-AUD-05 | ✅ |
| non_conforme → ré-audit | CT-AUD-07 | ✅ |
| brouillon → soumise (évidence) | CT-EVI-06 | ✅ |
| soumise → validee | CT-EVI-08 | ✅ |
| soumise → rejetee | CT-EVI-10 | ✅ |

### 13.3 Règles métier critiques

| Règle | Test | Statut |
|---|---|:---:|
| Anti-auto-validation | CT-EVI-09 | ☐ |
| Unicité audit / filiale / période | CT-AUD-04 | ☐ |
| Unicité rapport final | CT-RAP-04 | ☐ |
| CAC ne voit pas avant publication | CT-EVI-14 | ☐ |
| Versioning évidences | CT-EVI-05 | ☐ |
| Validation immuable | CT-EVI-16 | ☐ |
| Rejet commentaire obligatoire (min 5 car.) | CT-EVI-11, CT-EVI-12 | ☐ |
| Fichiers private (non accessibles en direct) | CT-SEC-03 | ☐ |

---

## 14. Légende et conventions

### Statuts de test

| Symbole | Signification |
|---|---|
| ☐ Réussi | Le test a produit le résultat attendu |
| ☐ Échoué | Le test n'a pas produit le résultat attendu — un bug est à enregistrer |
| ☐ Bloqué | Le test ne peut pas être exécuté (prérequis manquant, environnement, etc.) |

### Niveaux de priorité

| Priorité | Description |
|---|---|
| **Critique** | Blocant — doit passer avant toute mise en production |
| **Haute** | Important — doit passer dans le sprint de validation |
| **Moyenne** | Souhaitable — peut être traité en correction post-livraison |
| **Basse** | Mineur — amélioration future |

### Format des IDs

`CT-{MODULE}-{NUMERO}`

Exemples : `CT-AUTH-01`, `CT-AUD-05`, `CT-EVI-09`

---

*Document généré le 19/05/2026 — NSIA CAC Manager v1.0*
