# Vite & Gourmand

![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![MongoDB](https://img.shields.io/badge/MongoDB-6.0%2B-47A248?logo=mongodb&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?logo=chart.js&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-yellow.svg)
![Status](https://img.shields.io/badge/Status-En%20cours%20d%C3%A9veloppement-orange)

> **Application web de commande en ligne pour un traiteur événementiel** — Développée en PHP 8 MVC natif, avec double base de données MySQL (transactionnel) + MongoDB (analytique). Projet ECF — Titre Professionnel Développeur Web et Web Mobile (Studi).

---

## Sommaire

1. [Présentation et contexte](#présentation-et-contexte)
2. [Fonctionnalités détaillées](#fonctionnalités-détaillées)
3. [Architecture et rouages internes](#architecture-et-rouages-internes)
4. [Stack technique et choix technologiques](#stack-technique-et-choix-technologiques)
5. [Prérequis et installation pas à pas](#prérequis-et-installation-pas-à-pas)
6. [Utilisation et commandes utiles](#utilisation-et-commandes-utiles)
7. [Tests, qualité et sécurité](#tests-qualité-et-sécurité)
8. [Déploiement](#déploiement)
9. [Feuille de route (Roadmap) et améliorations futures](#feuille-de-route-roadmap-et-améliorations-futures)
10. [Contribution, licence et auteur(s)](#contribution-licence-et-auteurs)

---

## Présentation et contexte

### Problématique initiale

La société **Vite & Gourmand**, traiteur événementiel basé à Bordeaux, gérait ses commandes par téléphone et email. Ce processus manuel engendrait des erreurs de saisie, des oublis de relance, une absence de suivi client et aucune vision consolidée de l'activité (chiffre d'affaires, menus les plus vendus, satisfaction client).

### Solution apportée

Une application web complète permettant :
- **Aux visiteurs** : découvrir le catalogue de menus, filtrer par thème/régime/prix, consulter les avis validés, contacter l'entreprise.
- **Aux clients** : s'inscrire, passer commande en 3 étapes (prestation → menu → récapitulatif) avec calcul tarifaire temps réel (remise −10 % au-delà de `minimum + 5` personnes, frais de livraison selon distance OpenStreetMap), suivre leurs commandes, les modifier/annuler avant acceptation, déposer un avis noté 1–5 étoiles.
- **Aux employés** : gérer les menus/plats/allergènes/horaires (CRUD complet + upload d'images), piloter le workflow de statuts des commandes (`en attente → accepté → en préparation → en cours de livraison → livré → en attente retour matériel → terminée`), modérer les avis, filtrer les commandes (AJAX).
- **À l'administrateur** : créer/désactiver/réactiver des comptes employés (invitation par email avec token), consulter les statistiques analytiques (commandes, CA, note moyenne par menu) depuis MongoDB via graphiques Chart.js, calculer le chiffre d'affaires par menu avec filtres date/menu.

### Objectifs pédagogiques et fonctionnels

| Objectif | Statut |
|---|---|
| Architecture MVC native PHP 8 sans framework | ✅ Terminé |
| Double SGBD : MySQL (relationnel) + MongoDB (documentaire) | ✅ Terminé |
| Sécurité : SQLi, XSS, CSRF, IDOR, timing attack, session fixation | ✅ Terminé |
| Accessibilité RGAA (sémantique HTML5, contrastes, focus, alt) | 🟡 En cours (Sprint 5) |
| Déploiement en ligne (Docker + Railway/o2switch) | 🟡 En cours (Sprint 5) |
| Livrables documentaires (manuel, doc technique, gestion projet) | 🟡 Planifiés (Sprint 5) |

### Parcours utilisateur type (client)

```mermaid
flowchart TD
    A[Arrivée sur /] --> B{Connecté ?}
    B -->|Non| C[/menus - Catalogue filtré via API/]
    B -->|Oui| C
    C --> D[/menus/detail?id=X - Détail menu/]
    D --> E[Bouton Commander]
    E --> F{Session client ?}
    F -->|Non| G[/connexion?redirect=/commande/prestation/]
    F -->|Oui| H[/commande/prestation - Étape 1/]
    H --> I[/commande/menu - Étape 2 : choix menu + nb personnes/]
    I --> J[/commande/recapitulatif - Étape 3 : récap + confirmation/]
    J --> K[POST /commande/confirmer → BDD + Email]
    K --> L[/compte/commandes - Suivi frise chronologique/]
    L --> M[/compte/avis - Dépôt avis 1-5★/]
```

---

## Fonctionnalités détaillées

Regroupées par rôle / module, avec état d'avancement.

### 🌐 Visiteur (non connecté)

| Fonctionnalité | Route(s) | État |
|---|---|---|
| Page d'accueil + 6 derniers avis publiés | `GET /` | ✅ |
| Catalogue menus avec filtres dynamiques (prix, thème, régime, nb personnes) sans rechargement | `GET /menus`, `GET /api/menus` | ✅ |
| Détail menu : titre, description, prix, min personnes, dispo, régime, thème, galerie plats + allergènes | `GET /menus/detail` | ✅ |
| Formulaire de contact + envoi email (PHPMailer) | `GET/POST /contact` | ✅ |
| Mentions légales & CGV | `GET /mentions-legales`, `GET /cgv` | 🟡 En cours |
| Inscription (validation client JS regex + serveur, bcrypt, email bienvenue, RGPD) | `GET/POST /inscription` | ✅ |
| Connexion (password_verify, timing-attack safe, session_regenerate_id, redirect selon rôle) | `GET/POST /connexion` | ✅ |
| Mot de passe oublié (token cryptographique 1h, email reset, réponse générique) | `GET/POST /mot-de-passe-oublie`, `GET/POST /reinitialisation` | ✅ |

### 👤 Client (ROLE_CLIENT = 3)

| Fonctionnalité | Route(s) | État |
|---|---|---|
| Tunnel commande — Étape 1 : prestation (adresse, ville, date ≥ J+3, heure, calcul frais livraison Nominatim) | `GET/POST /commande/prestation` | ✅ |
| Tunnel commande — Étape 2 : menu + nb personnes (calcul prix temps réel JS + recalcul serveur, remise −10 % si ≥ min+5) | `GET/POST /commande/menu` | ✅ |
| Tunnel commande — Étape 3 : récapitulatif détaillé (prix brut, remise, frais livraison, total) | `GET /commande/recapitulatif`, `POST /commande/confirmer` | ✅ |
| Email confirmation commande (détail + PDF futur) | — | ✅ |
| Espace compte — Liste commandes avec statuts + filtres | `GET /compte/commandes` | ✅ |
| Détail commande + frise chronologique statuts (depuis `historique_statut_commande`) | `GET /compte/commande` | ✅ |
| Annulation commande (uniquement `en attente`) | `POST /compte/annuler` | ✅ |
| Modification date/heure prestation (uniquement `en attente`) | `GET/POST /compte/modifier` | ✅ |
| Profil : modification infos personnelles (nom, prénom, tél, adresse, ville, pays) | `GET/POST /compte/profil` | ✅ |
| Dépôt avis (note 1–5, commentaire, statut `en attente` → modération employé) | `GET/POST /compte/avis` | ✅ |
| Déconnexion sécurisée (destruction session + cookie) | `GET /deconnexion` | ✅ |

### 👷 Employé (ROLE_EMPLOYE = 2) — Hérité par Admin

| Fonctionnalité | Route(s) | État |
|---|---|---|
| Liste commandes + filtres AJAX (statut, client) | `GET /employe/commandes` | ✅ |
| Détail commande + changement statut suivant transitions autorisées | `GET /employe/commande`, `POST /employe/commande/statut` | ✅ |
| Insertion automatique dans `historique_statut_commande` à chaque changement | — | ✅ |
| Email automatique « retour matériel » (J+10 ouvrés, pénalité 600 €) si `prêt_materiel` | — | ✅ |
| CRUD Menus : création/modification/suppression + upload image (validation MIME, redimensionnement) | `GET/POST /employe/menus/creer`, `GET/POST /employe/menus/modifier`, `POST /employe/menus/supprimer` | ✅ |
| CRUD Plats : liste détaillée (nb menus, allergènes), création, modification, suppression, upload photo, liaison allergènes (many-to-many) | `GET /employe/plats`, `POST /employe/plats/enregistrer`, `POST /employe/plats/supprimer` | ✅ |
| CRUD Horaires d'ouverture (affichés dans footer) | `GET/POST /employe/horaires` | ✅ |
| Modération avis : validation / refus (mise à jour immédiate page d'accueil) | `GET /employe/avis`, `POST /employe/avis/valider` | ✅ |

### 🛡️ Administrateur (ROLE_ADMIN = 1)

| Fonctionnalité | Route(s) | État |
|---|---|---|
| Liste comptes employés (actifs en premier) | `GET /admin/employes` | ✅ |
| Création compte employé (email invitation token 48h, mot de passe inutilisable initial) | `GET/POST /admin/employes/creer` | ✅ |
| Désactivation / Réactivation compte employé (coupe session active via `verifier_compte_actif`) | `POST /admin/employes/desactiver`, `POST /admin/employes/reactiver` | ✅ |
| Tableau de bord statistiques (MongoDB) : graphique barres Chart.js (commandes valides/annulées, CA, note moyenne, total avis) | `GET /admin/statistiques`, `GET /api/admin/stats-menus` | ✅ |
| Chiffre d'affaires par menu + filtres (menu, date début/fin) | `GET /admin/chiffre-affaires` | ✅ |
| Synchronisation manuelle MySQL → MongoDB (script CLI) | `php scripts/sync_stats_mongo.php` | ✅ |

---

## Architecture et rouages internes

### Architecture globale

**Patron MVC natif PHP 8** — Point d'entrée unique `public/index.php` → charge config, core, contrôleurs, modèles → `router_dispatch()`.

```
vite_et_gourmand/
├── public/                 ← Document Root (exposé au web)
│   ├── index.php           ← Front controller
│   ├── .htaccess           ← mod_rewrite : tout vers index.php
│   ├── assets/             ← CSS, JS, images (Bootstrap 5, Chart.js, scripts maison)
│   └── uploads/menus/      ← Images uploadées par employés (protégé par .htaccess)
├── app/                    ← Code métier (inaccessible depuis le navigateur)
│   ├── config/             ← Connexions BDD, mail, constantes métier
│   ├── core/               ← Composants transversaux
│   ├── controllers/        ← Un contrôleur par domaine fonctionnel
│   ├── models/             ← Un modèle par entité (PDO préparé + MongoDB driver)
│   ├── views/              ← Templates PHP organisés par rôle
│   └── mail_templates/     ← Templates emails transactionnels (HTML + texte)
├── sql/                    ← 01_create_tables.sql, 02_seed_data.sql
├── scripts/                ← sync_stats_mongo.php (CLI)
├── docs/                   ← Livrables PDF (charte, manuels, docs techniques)
├── docker/                 ← Dockerfile, vhost.conf
├── compose.yaml            ← Stack Docker (app, db, mongo, phpmyadmin)
├── .env.example            ← Variables d'environnement (template)
└── vendor/                 ← Dépendances Composer
```

### Flux d'une requête (bout en bout)

```
1. Requête HTTP (ex: GET /menus/detail?id=3)
        │
        ▼
2. public/index.php
   - Charge .env (putenv)
   - Composer autoload
   - require config/, core/, controllers/, models/
        │
        ▼
3. router_dispatch() [app/core/router.php]
   - session_start_secure() (httponly, use_only_cookies)
   - verifier_compte_actif() → coupe session si compte désactivé
   - Parse METHOD + URI → clé "GET /menus/detail"
   - Trouve route dans get_routes() → 'menu_detail'
        │
        ▼
4. Contrôleur menu_detail() [app/controllers/menu_controller.php]
   - require_auth() / require_role() si protégé
   - Récupère param GET 'id' via get_param()
   - Appelle modèle menu_par_id($menu_id) [app/models/menu_model.php]
        │
        ▼
5. Modèle menu_par_id()
   - PDO prepared SELECT sur table `menu` + JOIN `regime`, `theme`
   - Second requête : plats du menu + GROUP_CONCAT allergènes
   - Retourne tableau associatif complet
        │
        ▼
6. Contrôleur → render('public/menu-detail', ['menu' => $menu, ...])
        │
        ▼
7. Vue app/views/public/menu-detail.php
   - Include partials/header.php, partials/footer.php
   - Échappe TOUTES les variables via e() [htmlspecialchars]
   - Affiche galerie, plats, allergènes, bouton Commander
        │
        ▼
8. Réponse HTML envoyée au navigateur
```

### Arborescence commentée des dossiers/fichiers principaux

| Chemin | Rôle |
|---|---|
| `public/index.php` | Front controller, bootstrapping complet |
| `public/.htaccess` | `RewriteEngine On` → tout vers `index.php` sauf assets/uploads existants |
| `app/config/database.php` | `getPDO()` singleton, DSN depuis `MYSQL_*` env, PDO::ERRMODE_EXCEPTION, FETCH_ASSOC |
| `app/config/mongo.php` | `getMongoClient()` (timeout 3s), `getMongoDB()`, `getMongoCollection()` |
| `app/config/mail.php` | `creer_mailer()` → PHPMailer configuré SMTP (Mailtrap dev, production réel) |
| `app/config/constants.php` | Constantes métier : frais livraison, remise, pénalité matériel, rôles, statuts, `TRANSITIONS_STATUT`, `STATUTS_ANNULABLES` |
| `app/core/router.php` | Table de 90+ routes `METHODE /chemin` → `fonction_controleur`, `router_dispatch()` |
| `app/core/request.php` | `get_param()`, `post_param()`, `post_raw()` — abstraction `$_GET`/`$_POST` |
| `app/core/response.php` | `redirect($url)`, `json_response($data, $code)` |
| `app/core/csrf.php` | `csrf_token()` (génère/stocke en session), `csrf_verifier()` (compare + unset) |
| `app/core/auth_middleware.php` | `require_auth()`, `require_role()`, `require_employe_ou_admin()`, `redirect_si_connecte()`, `verifier_compte_actif()` |
| `app/core/helpers.php` | `e()` (XSS), `est_connecte()`, `role_actuel()`, `prix_format()`, `date_fr()`, `badge_statut()` |
| `app/controllers/*_controller.php` | 9 contrôleurs : `home`, `auth`, `menu`, `commande`, `compte`, `contact`, `employe`, `admin`, `api` |
| `app/models/*_model.php` | 11 modèles : `utilisateur`, `token_reset`, `horaire`, `avis`, `menu`, `plat`, `allergene`, `commande`, `historique_statut`, `role`, `stats_mongo` |
| `app/views/` | Organisation par espace : `partials/`, `public/`, `auth/`, `commande/`, `compte/`, `employe/`, `admin/` |
| `app/mail_templates/*.php` | 7 templates : bienvenue, compte_employe_cree, confirmation_commande, invitation_avis, reinitialisation_mdp, retour_materiel |
| `scripts/sync_stats_mongo.php` | CLI : charge .env + vendor + config + models → `stats_mongo_synchroniser()` → `echo` |
| `sql/01_create_tables.sql` | MLD complet : 10 tables, FK, index, `historique_statut_commande` (extension MCD) |
| `sql/02_seed_data.sql` | Jeu de test : 3 rôles, 4 users (admin/employe/client×2), 5 menus + plats/allergènes, commandes multi-statuts |
| `docker/Dockerfile` | Image PHP 8.2-apache + extensions pdo_mysql, mongodb, gd, intl + Composer |
| `compose.yaml` | 4 services : app (port 8080), db (MySQL 8.4, 3306), mongo (MongoDB 8, 27017), phpmyadmin (8081) |

### Modèle de données (entités principales & relations)

```mermaid
erDiagram
    UTILISATEUR ||--o{ COMMANDE : "passe"
    UTILISATEUR }|--|| ROLE : "a"
    MENU ||--o{ COMMANDE : "concerne"
    MENU }|--o{ PLAT : "compose"
    PLAT }|--o{ ALLERGENE : "contient"
    COMMANDE ||--o{ AVIS : "genere"
    COMMANDE ||--o{ HISTORIQUE_STATUT : "trace"
    MENU ||--|| REGIME : "a"
    MENU ||--|| THEME : "a"
    UTILISATEUR ||--o{ HORAIRE : "gere (employe)"
```

| Table / Collection | Clé primaire | Points clés |
|---|---|---|
| `utilisateur` | `utilisateur_id` | email UNIQUE, password (bcrypt 60 chars), role_id FK, actif BOOLEAN |
| `role` | `role_id` | 1=Admin, 2=Employé, 3=Client |
| `menu` | `menu_id` | titre, description, prix_par_personne, nombre_personne_minimum, quantite_restante, regime_id FK, theme_id FK |
| `plat` | `plat_id` | titre_plat, photo (chemin relatif) |
| `allergene` | `allergene_id` | libelle (ex: Gluten, Crustacés…) |
| `compose` | (menu_id, plat_id) | Liaison N:M menu↔plat |
| `contient` | (plat_id, allergene_id) | Liaison N:M plat↔allergène |
| `commande` | `numero_commande` (VARCHAR UUID-like) | utilisateur_id FK, menu_id FK, date_prestation, heure_livraison, nombre_personne, prix_menu, prix_livraison, statut (ENUM-like), pret_materiel BOOLEAN, adresse_livraison, ville_livraison |
| `historique_statut_commande` | `historique_id` | commande_id FK, ancien_statut, nouveau_statut, date_changement (DATETIME), auteur_id FK |
| `avis` | `avis_id` | commande_id FK UNIQUE, note (1-5), commentaire, statut (`en attente`/`publié`/`refusé`), date_creation |
| `horaire` | `horaire_id` | jour_semaine (1-7), heure_ouverture, heure_fermeture, fermee BOOLEAN |
| `token_reset` | `token` (CHAR 64) | utilisateur_id FK, expires_at DATETIME, utilisé BOOLEAN |
| `stats_menus` (MongoDB) | `menu_id` (int) | Document : `{menu_id, titre, stats:{total_commandes, commandes_annulees, commandes_valides, taux_conversion, ca_total, note_moyenne, total_avis, total_vues}, last_updated: ISODate}` |

### Mécanismes clés

| Mécanisme | Implémentation |
|---|---|
| **Authentification** | Session PHP native, `password_hash(PASSWORD_BCRYPT)` / `password_verify()`, `session_regenerate_id(true)` à la connexion, cookies `httponly`, `use_only_cookies` |
| **Autorisation (RBAC)** | `require_auth()` → `require_role(ROLE_*)` → `require_employe_ou_admin()`, constants `ROLE_ADMIN=1`, `ROLE_EMPLOYE=2`, `ROLE_CLIENT=3` |
| **Protection CSRF** | Token unique par session (`$_SESSION['csrf_token']`), injecté dans chaque `<form method="post">`, vérifié via `csrf_verifier()` sur tout POST |
| **Protection XSS** | Fonction `e($str)` = `htmlspecialchars(ENT_QUOTES|ENT_SUBSTITUTE, UTF-8)` utilisée sur **toute** variable affichée dans les vues |
| **Injection SQL** | 100 % requêtes préparées PDO (`?` ou `:param`), aucune concaténation |
| **Timing attack login** | Hash factice vérifié même si email inconnu (`password_verify` constant-time) |
| **Gestion d'état commande** | Machine d'états `TRANSITIONS_STATUT` + `STATUTS_ANNULABLES` dans `constants.php`, appliquée côté employé + admin |
| **Traçabilité** | Toute transition → `INSERT INTO historique_statut_commande` (horodatage, auteur) |
| **Synchronisation MySQL → MongoDB** | `stats_mongo_synchroniser()` : agrégation SQL (commandes + avis) → `upsert` par `menu_id` dans collection `stats_menus`, `deleteMany` pour menus supprimés. Appelée après chaque écriture impactante via `stats_mongo_maj()` (try/catch silencieux). Script CLI `scripts/sync_stats_mongo.php` pour re-sync manuelle. |
| **Calcul tarifaire** | `calculer_prix_menu(prix_unitaire, nb_personnes, minimum)` → applique remise 10 % si `nb_personnes >= minimum + 5`. **Toujours recalculé serveur** avant `commande_creer()`. Frais livraison : `FRAIS_LIVRAISON_BASE (5 €) + FRAIS_LIVRAISON_KM (0,59 €/km)` via API Nominatim (OpenStreetMap) depuis `calculer_frais_livraison($ville)`. |
| **Emails transactionnels** | PHPMailer 7.1 + SMTP (Mailtrap dev). Templates `app/mail_templates/*.php` (HTML + AltBody texte). Envoi non-bloquant (try/catch + error_log). |
| **Upload images** | `employe_controller` : validation MIME (`image/jpeg`, `image/png`, `image/webp`), `getimagesize()`, redimensionnement GD max 1200px, nommage unique `uniqid().'.webp'`, stockage `public/uploads/menus/`. |

---

## Stack technique et choix technologiques

| Couche | Technologie | Version | Justification |
|---|---|---|---|
| **Langage Back-end** | PHP | 8.0+ | Typage strict, `match`, `nullsafe`, performances, requis ECF |
| **Architecture** | MVC natif | — | Maîtrise totale routage/session/requêtes, pas de framework opaque |
| **Base relationnelle** | MySQL | 8.4 | ACID, FK, transactions, données structurées (users, commandes, menus) |
| **Base NoSQL** | MongoDB | 8.0 | Documents flexibles pour stats agrégées par menu, écriture rapide, lecture analytique |
| **Driver MySQL** | PDO | natif | Requêtes préparées, portabilité, standard PHP |
| **Driver MongoDB** | `mongodb/mongodb` | ^2.3 | Driver officiel, API moderne, `UTCDateTime`, `upsert` |
| **Emails** | PHPMailer | ^7.1 | SMTP robuste, HTML+texte, pièces jointes, très utilisé |
| **Front-end CSS** | Bootstrap | 5.3 | Grille responsive, composants accessibles, CDN ou local |
| **Graphiques** | Chart.js | 4.x | Canvas, responsive, datasets simples pour barres admin |
| **JS Runtime** | Vanilla ES6+ | — | Fetch API, `URLSearchParams`, modules, pas de build step |
| **Géocodage** | Nominatim (OpenStreetMap) | API publique | Gratuit, pas de clé, calcul distance Bordeaux → ville livraison |
| **Gestion deps** | Composer | 2.x | Autoload PSR-4, lock file, scripts |
| **Conteneurisation** | Docker / Docker Compose | — | Reproductibilité dev/prod, services isolés (app, db, mongo, pma) |
| **Serveur Web** | Apache (mod_php) | 2.4 | `.htaccess` rewrite, simple, inclus dans image PHP officielle |
| **Versionnement** | Git / GitHub | — | Branches `main`/`develop`, feature branches, commits conventionnels FR |
| **Déploiement cible** | Railway / o2switch / Fly.io | — | Support Docker, HTTPS auto, variables d'env, bases managées |

---

## Prérequis et installation pas à pas

### Versions minimales requises

| Outil | Version minimale | Vérification |
|---|---|---|
| PHP | 8.0 (extensions `pdo_mysql`, `mongodb`, `mbstring`, `openssl`, `gd`, `intl`) | `php -m` |
| MySQL | 8.0 | `mysql --version` |
| MongoDB Community | 6.0 | `mongosh --version` |
| Composer | 2.x | `composer --version` |
| Git | 2.x | `git --version` |
| Docker + Compose | 20.x / 2.x | `docker --version && docker compose version` |

> **Recommandation Windows** : [Laragon](https://laragon.org/) (PHP, MySQL, MongoDB, Composer, Git, vhosts automatiques).

### 1. Cloner le dépôt

```bash
git clone https://github.com/pharouqy/vite_et_gourmand.git
cd vite_et_gourmand
```

### 2. Basculer sur la branche de développement

```bash
git checkout develop
```

### 3. Installer les dépendances PHP (Composer)

```bash
composer install
```

### 4. Configurer les variables d'environnement

```bash
cp .env.example .env
```

Éditer `.env` avec vos valeurs réelles (voir tableau ci-dessous).

| Variable | Rôle | Exemple (dev) | Requis |
|---|---|---|---|
| `MYSQL_HOST` | Hôte MySQL | `db` (Docker) / `127.0.0.1` (local) | ✅ |
| `MYSQL_DATABASE` | Nom base MySQL | `vite_et_gourmand` | ✅ |
| `MYSQL_USER` | Utilisateur MySQL | `farouk` | ✅ |
| `MYSQL_PASSWORD` | Mot de passe MySQL | `farouk` | ✅ |
| `MONGO_URI` | URI MongoDB (avec auth) | `mongodb://farouk:farouk@mongo:27017/vite_et_gourmand?authSource=admin` | ✅ |
| `APP_ENV` | Environnement | `local` / `production` | ✅ |
| `APP_URL` | URL publique de l'app | `http://localhost:8080` / `https://viteetgourmand.fr` | ✅ |
| `MAIL_HOST` | SMTP host | `sandbox.smtp.mailtrap.io` | ✅ |
| `MAIL_PORT` | SMTP port | `2525` | ✅ |
| `MAIL_USERNAME` | SMTP user | `votre_user_mailtrap` | ✅ |
| `MAIL_PASSWORD` | SMTP pass | `votre_pass_mailtrap` | ✅ |
| `MAIL_FROM` | Expéditeur emails | `noreply@viteetgourmand.fr` | ✅ |
| `MAIL_FROM_NAME` | Nom affiché | `Vite & Gourmand` | ✅ |

> ⚠️ **Ne jamais committer `.env`** (exclu par `.gitignore`).

### 5. Lancer la stack Docker (recommandé)

```bash
docker compose up -d --build
```

Services accessibles :
- **App** : http://localhost:8080
- **phpMyAdmin** : http://localhost:8081 (serveur `db`, user `farouk`, pass `farouk`)
- **MySQL** : port 3306 (host `db` interne, `localhost:3306` hôte)
- **MongoDB** : port 27017 (host `mongo` interne, `localhost:27017` hôte)

Le volume `./src/sql` est monté dans `/docker-entrypoint-initdb.d` → les scripts `01_create_tables.sql` puis `02_seed_data.sql` s'exécutent **automatiquement** au premier démarrage du conteneur `db`.

### 6. (Alternative sans Docker) Initialiser la base MySQL manuellement

```bash
mysql -u root -p
# Dans le client MySQL :
CREATE DATABASE vite_et_gourmand CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vite_et_gourmand;
SOURCE sql/01_create_tables.sql;
SOURCE sql/02_seed_data.sql;
```

### Directives d'initialisation SQL (fichiers `sql/01_create_tables.sql` et `sql/02_seed_data.sql`)

L'initialisation de la base de données MySQL s'effectue en deux étapes obligatoires, dans l'ordre indiqué ci-dessous.

#### Ordre d'exécution

| Ordre | Fichier | Rôle | Quand exécuter |
| :--- | :--- | :--- | :--- |
| 1 | [`sql/01_create_tables.sql`](src/sql/01_create_tables.sql:1) | Crée l'ensemble du schéma : 10 tables, clés étrangères, index, contraintes | À chaque création de base (première installation ou reset complet) |
| 2 | [`sql/02_seed_data.sql`](src/sql/02_seed_data.sql:1) | Insère le jeu de données de test : rôles, utilisateurs, menus, plats, allergènes, commandes, historique, avis | Après `01_create_tables.sql`, pour peupler la base avec des données de démonstration |

> ⚠️ `02_seed_data.sql` dépend de `01_create_tables.sql`. Exécuter `02` avant `01` provoquera des erreurs de clé étrangère (tables inexistantes).

#### Exécution manuelle (sans Docker)

```bash
# 1. Se connecter à MySQL
mysql -u root -p

# 2. Créer et sélectionner la base
CREATE DATABASE vite_et_gourmand CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vite_et_gourmand;

# 3. Exécuter dans l'ordre : structure puis données
SOURCE sql/01_create_tables.sql;
SOURCE sql/02_seed_data.sql;
```

#### Exécution via Docker Compose

Le volume `./src/sql` est monté dans `/docker-entrypoint-initdb.d` du conteneur `db`. Au premier démarrage, MySQL exécute automatiquement :

1. `01_create_tables.sql` — création du schéma
2. `02_seed_data.sql` — insertion des données de test

```bash
docker compose up -d --build
```

#### Réinitialisation complète (reseed)

Pour repartir d'une base propre (supprimer toutes les données et recréer) :

```bash
# Option A : Docker — recréer le volume MySQL
docker compose down -v
docker compose up -d --build

# Option B : Manuelle — drop + recréation
mysql -u root -p
DROP DATABASE IF EXISTS vite_et_gourmand;
CREATE DATABASE vite_et_gourmand CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vite_et_gourmand;
SOURCE sql/01_create_tables.sql;
SOURCE sql/02_seed_data.sql;
```

#### Contenus des fichiers

**`sql/01_create_tables.sql`** — Schéma (DDL)
- Tables de référence : `regime`, `theme`, `allergene`, `role`, `horaire`
- Utilisateurs : `utilisateur`, `token_reset`
- Menus/plats : `menu`, `plat`, `compose` (N:M), `contient` (N:M)
- Commandes : `commande`, `historique_statut_commande`, `avis`
- Clés étrangères ajoutées en fin de fichier

**`sql/02_seed_data.sql`** — Données de test (DML)
- 3 rôles (Admin, Employé, Client)
- 4 utilisateurs de démonstration (admin, employé, 2 clients)
- 5 menus avec régimes et thèmes
- 8 plats avec liaisons allergènes
- 6 commandes couvrant tous les statuts
- Historique de statuts pour la commande terminée
- 2 avis (1 publié, 1 en attente de modération)

### 7. Initialiser la collection MongoDB (stats)

```bash
# Via Docker
docker exec Vite_et_Gourmand php scripts/sync_stats_mongo.php

# Ou en local (si vendor/ chargé)
php scripts/sync_stats_mongo.php
```

Sortie attendue : `✅ Statistiques MongoDB synchronisées : 5 menu(s).`

### 8. Configurer le virtual host (si pas Docker)

Pointez le **DocumentRoot** de votre serveur (Apache/Nginx) vers `vite_et_gourmand/public/`.

Exemple Laragon : Menu → Virtual Host → Add → `vite-et-gourmand.test` → `…/vite_et_gourmand/public`.

Ajoutez `127.0.0.1 vite-et-gourmand.test` dans `/etc/hosts` (Linux/macOS) ou `C:\Windows\System32\drivers\etc\hosts` (Windows).

---

## Utilisation et commandes utiles

### Lancement en développement

| Méthode | Commande |
|---|---|
| **Docker (recommandé)** | `docker compose up -d` → http://localhost:8080 |
| **PHP built-in server** | `cd public && php -S localhost:8000` → http://localhost:8000 |
| **Laragon / XAMPP / MAMP** | Configurer vhost sur `public/` → http://vite-et-gourmand.test |

### Commandes disponibles (scripts)

| Action | Commande |
|---|---|
| Installer deps PHP | `composer install` |
| Mettre à jour deps | `composer update` |
| Synchroniser stats MySQL → MongoDB | `docker exec Vite_et_Gourmand php scripts/sync_stats_mongo.php` |
| Vider cache Composer | `composer dump-autoload -o` |
| Accéder au conteneur app | `docker exec -it Vite_et_Gourmand bash` |
| Logs app | `docker logs -f Vite_et_Gourmand` |
| Logs MySQL | `docker logs -f Vite_et_Gourmand-mysql` |
| Logs MongoDB | `docker logs -f Vite_et_Gourmand-mongo` |

### Endpoints API principaux

| Méthode | Route | Rôle | Protection | Exemple réponse |
|---|---|---|---|---|
| `GET` | `/api/menus` | Liste menus filtrée (prix_min, prix_max, theme_id, regime_id, nb_personnes) | Publique | `{success:true, count:3, menus:[…]}` |
| `GET` | `/api/menus/detail?id=3` | Détail menu unique | Publique | `{success:true, menu:{…}}` |
| `GET` | `/api/admin/stats-menus` | Stats par menu (depuis MongoDB) | Admin (session + rôle) | `{success:true, source:"mongodb", menus:[{menu_id:1, titre:"…", commandes_valides:12, ca_total:2450.00, note_moyenne:4.5, total_avis:8}, …]}` |

> Les routes API retournent **toujours** du JSON (`Content-Type: application/json`) via `json_response()`.

### Comptes de démonstration (après seed `02_seed_data.sql`)

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@viteetgourmand.fr` | `Admin@1234!` |
| Employé | `employe@viteetgourmand.fr` | `Employe@1234!` |
| Client 1 | `client@example.com` | `Client@1234!` |
| Client 2 | `client2@example.com` | `Client@1234!` |

> ⚠️ **Uniquement pour environnement local / développement.** Ne pas utiliser en production.

---

## Tests, qualité et sécurité

### Exécution des tests

> **État actuel** : Aucun jeu de tests automatisés n'est encore intégré (PHPUnit, Behat, Cypress). Prévu en amélioration future.

### Mesures de sécurité implémentées

| Vulnérabilité | Protection mise en place |
|---|---|
| **Injection SQL** | 100 % requêtes préparées PDO (`?` / `:param`), aucune concaténation |
| **XSS (Cross-Site Scripting)** | Fonction `e()` = `htmlspecialchars(ENT_QUOTES\|ENT_SUBSTITUTE, 'UTF-8')` sur **toute** variable affichée dans les vues |
| **CSRF (Cross-Site Request Forgery)** | Token unique par session (`$_SESSION['csrf_token']`), injecté dans chaque `<form method="post">`, vérifié via `csrf_verifier()` sur tout POST |
| **Session Fixation** | `session_regenerate_id(true)` à la connexion réussie |
| **Timing Attack (login)** | Hash factice vérifié via `password_verify()` même si email inconnu → temps constant |
| **IDOR (Insecure Direct Object Reference)** | Vérification ownership dans `compte_commande_detail()`, `compte_annuler()`, `compte_modifier_form()` : `(int)$commande['utilisateur_id'] === (int)$_SESSION['utilisateur_id']` |
| **Élévation de privilèges** | Middleware `require_role()`, `require_employe_ou_admin()` sur chaque route protégée, constants `ROLE_*` |
| **Compte désactivé** | `verifier_compte_actif()` appelé à chaque `router_dispatch()` → vide session + flash + redirect `/connexion` |
| **Mots de passe** | `password_hash(PASSWORD_BCRYPT)` (coût par défaut 10), longueur ≥ 10, regex impose maj/min/chiffre/spécial |
| **Tokens reset** | 64 chars hexadécimaux (`bin2hex(random_bytes(32))`), expiration 1h, usage unique (`utilisé` BOOLEAN), stockés en BDD |
| **Cookies de session** | `session.cookie_httponly=1`, `session.use_only_cookies=1` (production : `session.cookie_secure=1`) |
| **Validation entrée** | Côté serveur systématique (longueur, format email, regex téléphone, bornes numériques, whitelist statuts) |
| **Upload fichiers** | Validation MIME (`getimagesize()` + `mime_content_type()`), extension autorisée, redimensionnement GD, nom aléatoire, stockage hors webroot si possible |
| **CORS** | Pas d'API publique CORS (routes API same-origin). Si futur besoin : header `Access-Control-Allow-Origin` restrictif. |
| **Headers de sécurité** | À ajouter en production : `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` |

### Qualité de code

- **Typage strict** : `declare(strict_types=1)` sur tous les fichiers PHP.
- **PSR-12** : Indentation 4 espaces, accolades ouvrantes sur même ligne, noms `snake_case` fonctions/variables, `PascalCase` classes (si futures).
- **Séparation des responsabilités** : Aucune requête SQL dans les vues, aucune logique métier dans les templates, modèles = seule couche d'accès aux données.
- **Gestion d'erreurs** : `try/catch` sur envois email, sync MongoDB, transactions PDO (`beginTransaction` / `commit` / `rollBack`).
- **Journalisation** : `error_log()` pour échecs mail, sync Mongo, erreurs PDO (code 23000 = FK violation).

---

## Déploiement

### Préparation du build production

1. **Variables d'environnement production** : créer `.env` avec valeurs réelles (MySQL managé, MongoDB Atlas, SMTP production, `APP_ENV=production`, `APP_URL=https://…`).
2. **Activer HTTPS** : dans `app/config/database.php` → décommenter `ini_set('session.cookie_secure', '1');` dans `session_start_secure()`.
3. **Optimiser Composer** : `composer install --no-dev --optimize-autoloader --classmap-authoritative`.
4. **Assets** : minifier CSS/JS si souhaité (actuellement servis tels quels).
5. **Docker production** : utiliser `docker/Dockerfile` (multi-stage possible) + `docker compose -f compose.yaml -f compose.prod.yaml up -d`.

### Déploiement Railway (exemple)

```bash
# 1. Installer Railway CLI
npm i -g @railway/cli
railway login

# 2. Initialiser le projet
railway init

# 3. Ajouter services MySQL + MongoDB via dashboard Railway
# 4. Configurer les variables d'env dans l'onglet Variables (copier .env production)
# 5. Déployer
railway up
```

### Déploiement o2switch (mutualisé)

1. Compiler l'image Docker localement ou utiliser le builder o2switch.
2. Pousser sur GitHub → configurer webhook o2switch Git Deploy.
3. Pointer le sous-domaine vers `public/`.
4. Importer `sql/01_create_tables.sql` + `02_seed_data.sql` via phpMyAdmin o2switch.
5. Configurer MongoDB Atlas (cluster gratuit M0) → URI dans variables d'env.
6. Configurer SMTP o2switch ou Mailtrap production.

### Checklist pré-déploiement

- [ ] `APP_ENV=production` et `APP_URL=https://…`
- [ ] `session.cookie_secure=1` activé
- [ ] Clés SMTP production valides
- [ ] Base MySQL créée + seed exécuté
- [ ] Collection MongoDB initialisée (`sync_stats_mongo.php`)
- [ ] `composer install --no-dev -o`
- [ ] `.env` **non** présent dans le dépôt (`.gitignore` OK)
- [ ] Permissions `public/uploads/menus/` écriture par `www-data`
- [ ] HTTPS + HSTS configurés (reverse proxy ou Railway/o2switch auto)
- [ ] Sauvegardes planifiées (MySQL dump, MongoDB export)

---

## Feuille de route (Roadmap) et améliorations futures

### Sprint 5 — En cours / Planifié

| ID | User Story | Description | État |
|---|---|---|---|
| US-5.1 | Pages légales | Mentions légales + CGV accessibles, conformes RGPD | 🟡 En cours |
| US-5.2 | Audit sécurité transversal | Revue complète SQLi, XSS, CSRF, IDOR, headers, logs | 🟡 En cours |
| US-5.3 | Audit accessibilité RGAA | Alt images, contrastes, focus visible, landmarks ARIA, navigation clavier | 🟡 En cours |
| US-5.4 | Déploiement en ligne | Railway / o2switch + HTTPS + variables prod + monitoring | 🟡 En cours |
| US-5.5 | Finalisation README + Git | Ce document, tags de version, changelog | 🟡 En cours |
| US-5.6 | Manuel utilisation PDF | 4 rôles, captures d'écran, pas-à-pas | ⬜ Planifié |
| US-5.7 | Documentation technique PDF | Choix archi, MLD, UML, déploiement, API | ⬜ Planifié |
| US-5.8 | Doc gestion projet PDF | Backlog, sprints, rétros, risques, planning | ⬜ Planifié |

### Améliorations post-ECF (hors périmètre)

| Idée | Bénéfice | Complexité |
|---|---|---|
| Tests unitaires (PHPUnit) sur modèles & calcul tarifaire | Régression zéro, confiance refactor | Moyenne |
| Migration vers micro-framework (Slim 4 / Lumen) | Routeur robuste, middleware natif, DI container | Moyenne |
| Paiement en ligne (Stripe / PayPlug) | Encaissement direct, commande confirmée payée | Élevée |
| Personnalisation plats dans menu (choix entrée/plat/dessert) | UX client, différenciation métier | Élevée |
| Notifications temps réel (WebSockets / SSE) | Employé alerté nouvelle commande, client notifié changement statut | Moyenne |
| Export CSV/Excel CA admin | Comptabilité, analyse externe | Faible |
| Audit RGAA avec lecteur d'écran (NVDA/JAWS) | Conformité légale, inclusion | Moyenne |
| Cache HTTP (ETag, Last-Modified) + Redis sessions | Performance, scalabilité | Moyenne |
| CI/CD GitHub Actions (lint, test, build, deploy) | Automatisation, qualité continue | Moyenne |

---

## Contribution, licence et auteur(s)

### Guide rapide pour contribuer

1. **Fork** le dépôt sur GitHub.
2. Créer une branche de fonctionnalité : `git checkout -b feature/ma-nouvelle-fonctionnalite`.
3. Développer en respectant les conventions :
   - `declare(strict_types=1)` sur chaque fichier PHP.
   - Requêtes préparées PDO uniquement.
   - Échappement `e()` sur toute sortie HTML.
   - Token CSRF sur tout formulaire POST.
   - Messages de commit en français, présent, descriptifs : `Ajoute la validation CSRF sur le formulaire de commande`.
4. Tester localement (Docker `compose up`).
5. **Pull Request** vers `develop` avec description claire (quoi, pourquoi, comment tester).
6. Revue de code → merge → suppression branche.

### Licence

Ce projet est réalisé dans un cadre pédagogique (**ECF — Studi**). Il est diffusé sous licence **MIT** pour permettre la consultation et l'apprentissage, mais **n'est pas destiné à un usage commercial** sans accord explicite.

```
MIT License

Copyright (c) 2025 Younsi Farouk

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

### Auteur

**Younsi Farouk** — Étudiant en Titre Professionnel Développeur Web et Web Mobile (Studi)

- GitHub : [@pharouqy](https://github.com/pharouqy)
- LinkedIn : [faroukyounsi](https://linkedin.com/in/faroukyounsi)

---

> *Document généré dans le cadre de l'ECF — Vite & Gourmand — Décembre 2026*
