# Architecture de communication — Vite & Gourmand

## 1. Vue d'ensemble de l'architecture

- **Application** : Vite & Gourmand — plateforme de commande en ligne traiteur (ECF Studi).
- **Pattern** : monolithe modulaire PHP avec front controller (`src/public/index.php`) et routeur procédural (`src/app/core/router.php`).
- **Frontend** : pages PHP rendues côté serveur + assets statiques (`src/public/assets/css`, `src/public/assets/js`), appels AJAX vers `/api/*`.
- **Backend** : PHP 8.x, contrôleurs dans `src/app/controllers`, services/helpers dans `src/app/core`.
- **Données** : MySQL (PDO) via `src/app/config/database.php` pour l'état transactionnel ; MongoDB via `src/app/config/mongo.php` pour les statistiques/agrégats ; PHPMailer via `src/app/config/mail.php` pour les emails.
- **Infrastructure** : Docker (`compose.yaml`, `docker/Dockerfile`, `docker/vhost.conf`), Apache/Nginx virtuel host, variables d'environnement `.env`.
- **Sécurité** : session HTTP-only, middleware `verifier_compte_actif`, CSRF token rotation, contrôle de rôle (`require_auth`, `require_role`, `require_employe_ou_admin`), échappement HTML `e()`.

## 2. Schéma principal d'architecture de communication

```mermaid
flowchart TD
    subgraph Client[Client / Interface utilisateur]
        Browser[Navigateur]
        JS[Scripts JS\navis.js commande.js filtres-menus.js statistiques.js validation-form.js confirm.js]
        Views[Vues PHP\nsrc/app/views]
    end

    subgraph Entry[Point d'entrée & Routage]
        Index[src/public/index.php]
        Router[src/app/core/router.php]
        Request[src/app/core/request.php]
        Response[src/app/core/response.php]
    end

    subgraph Security[Sécurité & Middleware]
        Session[Session PHP sécurisée]
        CSRF[src/app/core/csrf.php]
        AuthMW[src/app/core/auth_middleware.php]
        Helpers[src/app/core/helpers.php]
    end

    subgraph Business[Logique métier]
        Ctrls[Contrôleurs\nhome auth menu commande compte contact employe admin api]
    end

    subgraph Data[Accès aux données]
        Models[Modèles\nutilisateur token_reset horaire avis menu plat allergene commande historique_statut stats_mongo]
        PDO[src/app/config/database.php]
        Mongo[src/app/config/mongo.php]
        MySQL[(MySQL)]
        MongoDB[(MongoDB)]
    end

    subgraph Config[Configuration & Dépendances]
        Env[.env]
        Const[src/app/config/constants.php]
        Composer[vendor/autoload.php]
    end

    subgraph Third[Services tiers]
        Mailer[src/app/config/mail.php]
        SMTP[SMTP / Mailtrap]
        Templates[src/app/mail_templates]
    end

    Browser -->|HTTP GET/POST| Index
    Index -->|require configs/core/controllers/models| Composer
    Index --> Env
    Index --> Const
    Index --> PDO
    Index --> Mongo
    Index --> Mailer
    Index --> Router
    Router --> Session
    Router --> AuthMW
    Router -->|dispatch route| Ctrls
    Ctrls --> Request
    Ctrls --> Response
    Ctrls --> CSRF
    Ctrls --> Helpers
    Ctrls --> Models
    Models --> PDO
    Models --> Mongo
    PDO --> MySQL
    Mongo --> MongoDB
    Ctrls -->|render view| Views
    Views --> Browser
    Ctrls -->|json_response| Browser
    JS -->|Fetch AJAX /api/*| Router
    Ctrls -->|creer_mailer + templates| Mailer
    Mailer --> SMTP
    Templates --> Mailer
```

## 3. Diagrammes de séquence des flux critiques

### 3.1 Authentification

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant R as Routeur
    participant A as auth_controller
    participant M as utilisateur_model
    participant DB as MySQL
    U->>R: POST /connexion
    R->>A: auth_connexion_traiter
    A->>A: csrf_verifier
    A->>M: vérifier identifiants
    M->>DB: SELECT utilisateur
    DB-->>M: données utilisateur
    M-->>A: résultat
    A->>A: session utilisateur_id role_id
    A-->>U: redirect selon rôle
```

### 3.2 Création/soumission d'une commande

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant R as Routeur
    participant C as commande_controller
    participant M as commande_model
    participant DB as MySQL
    participant Mail as PHPMailer
    U->>R: POST /commande/confirmer
    R->>C: commande_confirmer
    C->>C: require_auth + csrf_verifier
    C->>M: créer commande
    M->>DB: INSERT commande
    DB-->>M: id commande
    M-->>C: commande créée
    C->>Mail: creer_mailer + template confirmation
    Mail-->>U: email confirmation
    C-->>U: redirect recapitulatif
```

### 3.3 Requête asynchrone critique — statistiques admin

```mermaid
sequenceDiagram
    participant JS as statistiques.js
    participant R as Routeur
    participant Api as api_controller
    participant SM as stats_mongo_model
    participant Mongo as MongoDB
    JS->>R: GET /api/admin/stats-menus
    R->>Api: api_admin_stats
    Api->>Api: require_employe_ou_admin
    Api->>SM: agréger statistiques
    SM->>Mongo: find/aggregate
    Mongo-->>SM: documents
    SM-->>Api: données
    Api-->>JS: json_response
```

## 4. Matrice de communication fichier par fichier

| Fichier | Responsabilité | Entrées (appelé par) | Sorties (appelle) | Données échangées |
|---|---|---|---|---|
| `src/public/index.php` | Front controller, bootstrap | Serveur web | `.env`, `vendor/autoload.php`, configs, core, contrôleurs, modèles, `router.php` | Variables d'environnement, classes Composer |
| `src/app/core/router.php` | Table de routage + dispatch | `index.php` | Contrôleurs, session, `verifier_compte_actif` | URI, méthode HTTP, nom fonction contrôleur |
| `src/app/core/request.php` | Accès GET/POST/AJAX | Contrôleurs | `$_GET`, `$_POST`, `$_SERVER` | Paramètres formulaires |
| `src/app/core/response.php` | Redirection, JSON, rendu vue | Contrôleurs | Vues PHP | Données extraites vers vue, JSON |
| `src/app/core/csrf.php` | Génération/vérification CSRF | Vues, contrôleurs POST | Session | Token CSRF |
| `src/app/core/auth_middleware.php` | Garde d'authentification/rôles | Contrôleurs, routeur | `helpers.php`, session, `utilisateur_model` | IDs session, rôle |
| `src/app/core/helpers.php` | Fonctions utilitaires | Vues, contrôleurs | Session, constantes | Chaînes échappées, prix, dates |
| `src/app/config/database.php` | Connexion PDO MySQL singleton | `index.php`, modèles | MySQL | DSN, identifiants, PDO |
| `src/app/config/mongo.php` | Connexion MongoDB | `index.php`, `stats_mongo_model` | MongoDB | URI, base/collection |
| `src/app/config/mail.php` | Fabrique PHPMailer | Contrôleurs email | SMTP | Host, port, credentials |
| `src/app/config/constants.php` | Constantes métier | Tous | — | Frais, rôles, statuts, transitions |
| `src/app/controllers/*.php` | Logique de requête HTTP | Routeur | Modèles, core, vues, mailer | Formulaires, données modèle, vues |
| `src/app/models/*.php` | Accès données | Contrôleurs | PDO/Mongo | Entités SQL/NoSQL |
| `src/app/views/**/*.php` | Rendu HTML | Contrôleurs via `render()` | Partials, helpers | Variables extraites |
| `src/public/assets/js/*.js` | Interactions client | Navigateur | Routes HTTP `/api/*` | JSON, FormData |
| `src/app/mail_templates/*.php` | Templates email | Contrôleurs | PHPMailer | Données commande/utilisateur |
| `src/scripts/sync_stats_mongo.php` | Synchronisation stats | Cron/manuel [À VÉRIFIER] | MySQL, MongoDB | Agrégats |

## 5. Analyse technique et points de vigilance

- **Couplage fort** : le bootstrap `index.php` charge manuellement tous les contrôleurs et modèles ; toute nouvelle classe/fichier doit être ajouté à la main.
- **Routeur procédural** : dépend de fonctions globales ; risque de collisions de noms et testabilité limitée.
- **SPOF base de données** : MySQL central pour l'état transactionnel ; `verifier_compte_actif` dépend de MySQL et tolère son indisponibilité, mais les pages métier échoueront.
- **Sécurité** : CSRF en rotation après validation (risque si plusieurs onglets) ; `session.cookie_secure` commenté (HTTPS non forcé en production) — à vérifier.
- **MongoDB** : timeout court de 3 s ; si MongoDB indisponible, les statistiques échouent mais l'application reste partiellement utilisable.
- **Uploads** : `src/public/uploads/menus` stocke des fichiers ; validation/sécurité des uploads [À VÉRIFIER] dans les contrôleurs employé/admin.
- **Email** : dépendance SMTP externe ; envoi synchrone dans le flux de commande peut ralentir la réponse.
- **Gestion d'erreurs** : pas de gestionnaire global visible ; erreurs PDO/Mongo peuvent remonter brutes [À VÉRIFIER].