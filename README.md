# 🪵 L'Atelier du Gier (cfai-sb-tp3)

Bienvenue sur le dépôt de **L'Atelier du Gier**, le site vitrine d'une ébénisterie artisanale (fictive) de la vallée du Gier, dans la Loire (42). Réalisé en PHP pour le TP 3 du CFAI, selon le modèle MVC d'un framework « maison », avec une base SQLite.

| Où ? | Quoi ? |
| --- | --- |
| [Ce dépôt](https://github.com/Teksya/cfai-sb-tp3) | Le code du site |
| http://localhost/cfai-tp3/ | Le site en local, avec WampServer |
| [AGENTS.md](AGENTS.md) | Les règles du projet : KISS, sécurité, architecture MVC, exigences du TP 3 |
| [database/](database/) | Les migrations de la base (schéma de l'énoncé : `categories`, `articles`, `messages`) et les données d'essai : 4 catégories, 5 articles (`seed.sql`) |
| [CONTROLE.md](CONTROLE.md) | La liste de contrôle avant de rendre, point par point |

### 📚 Concept du projet

L'atelier fabrique et présente des meubles, des luminaires et des objets en bois massif. Le visiteur découvre le travail de l'atelier dans une scène 3D, parcourt les créations (filtre, recherche, tri), ouvre la fiche d'un article et laisse un message. L'équipe gère le site depuis un panel d'administration.

> 🧪 C'est un projet d'école : l'entreprise, les créations, les prix et l'adresse sont fictifs, rien n'est vendu.

### 🚀 Fonctionnalités

- **Accueil immersif en 3D** (WebGL, Three.js), au rythme du défilement :
  - la présentation de l'atelier et ses valeurs s'affichent pendant qu'une planche de chêne brute est rabotée (chaque copeau a sa forme), assemblée puis huilée jusqu'à devenir une table ;
  - la caméra entre ensuite dans la salle d'exposition : **chaque création disponible**, lue en base, est présentée sur son socle avec son nom, sa catégorie, son prix et un lien vers sa fiche ;
  - « Faites défiler » déroule toute la visite tout seul ; molette, toucher ou clavier reprennent la main ;
  - remonter rejoue l'animation à l'envers ; la fin se fond dans la page.
- **Accueil** (suite) : les **3 dernières créations disponibles** et un formulaire de contact rapide.
- **Modèles 3D pour tous les articles** : cartes, accueil et fiche (on fait tourner la pièce à la souris). Une animation « Façonnage… » s'affiche pendant le chargement, les textures de bois sont peintes en arrière-plan par un Web Worker, puis chaque pièce apparaît en douceur.
- **Nos créations** : les articles disponibles avec image, nom, catégorie (par jointure), description et prix. **Filtre par catégorie** (liste alimentée par la base), **recherche par nom** et **tri par prix**, traités côté serveur en requêtes préparées. Les articles indisponibles n'apparaissent jamais.
- **Fiche article** (`/article/{id}`) : image, nom, catégorie, description complète et prix.
- **Contact** : nom, e-mail, message, enregistrés dans la base (table `messages`), avec un retour vert en cas de succès et rouge en cas d'erreur.
- **Compte et connexion** : inscription, code par e-mail à 6 chiffres, mot de passe oublié, double authentification, profil. Connexion freinée après 5 échecs sur un compte ou 20 depuis une même IP.
- **E-mails** par le serveur SMTP Stalwart, réglé dans le panel.
- **Panel admin** (`/admin`, comptes au rôle `admin`) : menu latéral par thème, tableau de bord (articles disponibles, catégories, messages non lus, messages à traiter, derniers articles, état du système, actions rapides) et ces modules :
  - **Articles** : CRUD complet. Liste avec image, catégorie (jointure), prix, disponibilité, total, recherche et filtre ; création et modification (formulaire validé, image JPEG / PNG / WebP envoyée et hébergée par le site, modèle 3D) ; bascule disponible / indisponible en un clic ; suppression après confirmation ;
  - **Catégories** (bonus) : création, renommage, suppression refusée si un article l'utilise ;
  - **Messages** : messages du formulaire de contact avec le nombre de non lus, lecture (qui marque comme lu), suppression après confirmation ;
  - **Utilisateurs** : liste des comptes, passage admin / utilisateur, suppression ;
  - **Mot de passe** : définir un nouveau mot de passe pour un utilisateur ;
  - **E-mails** : configuration du serveur SMTP (le mot de passe n'est jamais réaffiché) et e-mail de test ;
  - **Maintenance** : mode maintenance (page d'attente avec message, connexion et administrateurs restent ouverts) et outils :
    - **Système** : versions de PHP et SQLite, extensions, fuseau horaire, dossiers accessibles en écriture, espace disque ;
    - **Journaux** : connexions réussies et actions sensibles, échecs de connexion (adresse en empreinte), journal du site ;
    - **Sauvegarde** : copie de la base (`VACUUM INTO`) dans `storage/backups`, téléchargement et suppression ;
    - **Purger `storage/tmp`** avec le nombre de fichiers concernés, sans jamais toucher la base ni les sauvegardes ;
  - **Base de données** : taille du fichier, tables et nombre de lignes, contrôle d'intégrité (`PRAGMA integrity_check`) et des clés étrangères (`PRAGMA foreign_key_check`) avec les erreurs en rouge, et bouton « Optimiser la base » (`VACUUM` + `ANALYZE`) suivi d'un message vert.

  Chaque action est inscrite dans le journal d'audit.
- **Charte bois, terre et crème** : titres en serif (Fraunces), thème crème par défaut et thème « noyer » sombre, choix mémorisé dans le navigateur.
- **Accessibilité** : la scène 3D est remplacée par l'accueil classique sans JavaScript, sans WebGL ou avec `prefers-reduced-motion`. Le site est utilisable au clavier et s'affiche sur mobile.

### 📸 Aperçu

La visite 3D de l'accueil, au fil du défilement : rabotage, assemblage, puis la salle d'exposition des créations.

<p align="center"><img src="docs/screenshots/visite.gif" width="720" alt="Animation de la visite 3D de l'atelier"></p>

| Accueil | Rabotage |
| :---: | :---: |
| <img src="docs/screenshots/accueil-visite.jpg" width="400" alt="Accueil : présentation de l'atelier dans la scène 3D"> | <img src="docs/screenshots/accueil-rabotage.jpg" width="400" alt="Le rabot fait voler les copeaux"> |
| **Assemblage** | **Salle d'exposition** |
| <img src="docs/screenshots/accueil-assemblage.jpg" width="400" alt="La planche devient une table"> | <img src="docs/screenshots/accueil-exposition.jpg" width="400" alt="Une création sur son socle"> |
| **Nos créations** | **Fiche article** |
| <img src="docs/screenshots/creations.jpg" width="400" alt="Catalogue avec modèles 3D"> | <img src="docs/screenshots/fiche-article.jpg" width="400" alt="Fiche d'un article"> |
| **Contact** | **Panel : base de données** |
| <img src="docs/screenshots/contact.jpg" width="400" alt="Page contact"> | <img src="docs/screenshots/panel-base-de-donnees.jpg" width="400" alt="Module Base de données du panel"> |

### 🔍 Jusqu'où va le projet

- Le premier administrateur se crée dans la base : `UPDATE users SET role = 'admin' WHERE email = '…';`.
- On ne peut pas encore changer d'adresse e-mail.

## 🛠️ Lancer en local

Il te faut [WampServer](https://www.wampserver.com/) avec PHP 8.3 (extension `pdo_sqlite`, active par défaut). Aucun serveur de base de données : la base est un fichier SQLite.

1. Copie `.env.example` en `.env` (ignoré par git) et ajuste `APP_URL` si besoin.
2. Crée les tables, puis ajoute les offres de démo :

```bash
bin\migrate.bat
```

```bash
bin\migrate.bat seed
```

3. Rends le projet accessible dans `www` avec un lien vers **la racine** du projet (PowerShell). Le `.htaccess` racine ne laisse passer que `public/` :

```powershell
New-Item -ItemType Junction -Path C:\wamp64\www\cfai-tp3 -Target "$PWD"
```

4. Ouvre http://localhost/cfai-tp3/.
5. Pour les e-mails, connecte-toi avec un compte admin et règle le serveur SMTP dans **Admin → E-mails** (serveur Stalwart : `mail.olivier-dutoit.fr`, port 465, SSL/TLS).

> 🗃️ `bin\migrate.bat` n'applique que les migrations manquantes : tu peux le relancer après chaque `git pull` sans perdre tes données. `bin\migrate.bat fresh`, lui, **supprime toutes les tables** avant de tout recréer.

| Réglage | Où ? | Rôle |
| --- | --- | --- |
| `APP_URL` | `.env` | Adresse du site, utilisée dans les liens des e-mails |
| `DB_DATABASE` | `.env` | Nom du fichier SQLite dans `storage/database/` |
| `MAIL_FROM_NAME` | `.env` | Nom de l'expéditeur des e-mails |
| Serveur SMTP | Panel, module E-mails | Serveur, port, chiffrement, identifiant et mot de passe (table `settings`) |
| Rôles, longueur du mot de passe | `config/admin.php` | Règles du panel |
| Chemins ouverts pendant la maintenance | `config/maintenance.php` | Connexion toujours possible |
| Seuils anti-brute-force | `config/rate.php` | 5 échecs par compte, 20 par IP, sur une heure |

> 📬 Sans serveur SMTP réglé, aucun e-mail ne part : son contenu, code compris, est écrit dans `storage/logs/app-AAAA-MM-JJ.log`. C'est pratique pour tester en local. Les erreurs du site arrivent dans le même fichier.

### 🧪 Tests et lint

Aucune dépendance à installer : les scripts utilisent le PHP de WAMP (et son Xdebug pour la couverture).

```bash
bin\test.bat
```

```bash
bin\coverage.bat
```

```bash
bin\lint.bat
```

Les tests utilisent une base dédiée, `storage/database/testing.sqlite`, vidée avant chaque test, et le serveur PHP intégré sur `127.0.0.1:8765` : ta base n'est jamais touchée et aucun e-mail ne part. Les mêmes tests tournent sur GitHub Actions à chaque push.

### 🌐 Ouvrir le site au réseau local

Par défaut, WampServer refuse les autres postes (erreur 403). Pour ouvrir uniquement `/cfai-tp3`, ajoute ce bloc dans la `<VirtualHost>` de `C:\wamp64\bin\apache\apache2.4.65\conf\extra\httpd-vhosts.conf`, puis redémarre Apache :

```apache
<Location "/cfai-tp3">
  Require all granted
</Location>
```

phpMyAdmin et le reste de `www` restent accessibles uniquement en local.

## ⚙️ Comment ça marche : le modèle MVC

Le site suit le modèle **MVC** d'un framework « maison » inspiré de Laravel, sans aucune dépendance :

- **Modèle** (`app/Models/`) : les données et leurs requêtes SQL, toujours préparées ;
- **Vue** (`resources/views/`) : l'affichage, sans logique métier ;
- **Contrôleur** (`app/Http/Controllers/`) : reçoit la demande, sollicite le modèle, choisit la vue.

1. **Point d'entrée unique** : le `.htaccess` racine refuse tout sauf `public/`, qui envoie chaque requête vers `public/index.php`.
2. **Démarrage** (`bootstrap/app.php`) : chargement des classes, création de l'`Application` (le conteneur de services), puis des providers : services, vues, routes.
3. **Middleware globaux** (`app/Http/Kernel.php`) : en-têtes de sécurité, gestion des erreurs, session, jeton CSRF, mode maintenance.
4. **Routeur** (`routes/web.php`) : il trouve la route, applique ses middleware (`auth`, `admin`, `guest`), puis appelle le contrôleur.
5. **Contrôleur → modèle → vue** : le contrôleur renvoie `view('nom', [...])` (page HTML dans le layout) ou `json([...])` (API).
6. **API JSON** (`/api/...`) : les formulaires sont envoyés en JSON par `app.js`, et l'API répond `{ redirect }`, `{ message }` ou `{ error }`. Sans JavaScript, les mêmes formulaires partent en POST classique et l'API redirige vers la bonne page.
7. **Sécurité** :
   - requêtes SQL préparées (PDO), uniquement dans les modèles ;
   - affichage échappé avec `e()` ;
   - mots de passe hachés en Argon2id, codes hachés ;
   - jeton CSRF exigé sur toutes les requêtes `POST` ;
   - en-têtes de sécurité, dont une politique de contenu (CSP) qui bloque tout script non prévu ;
   - identifiant de session régénéré à la connexion ;
   - cookie `HttpOnly` et `SameSite=Lax`, `Secure` dès que le site est en HTTPS ;
   - HTTPS forcé par le `.htaccess` hors du poste local ;
   - base SQLite, journaux et configuration rangés hors de `public/` et refusés par Apache (403) ;
   - actions sensibles (mot de passe, double authentification, résiliation, actions du panel) inscrites dans une table d'audit ;
   - connexion freinée après 5 échecs sur un compte ou 20 depuis une même IP ;
   - filtre, recherche et tri du catalogue en requêtes préparées ; le tri est choisi dans une liste fixe ;
   - Three.js est servi par le site lui-même, jamais depuis un CDN, pour respecter la CSP.
8. **E-mails** : `app/Services/Mailer.php` parle directement en SMTP chiffré au serveur Stalwart, sans librairie.

| Où trouver… | Fichier |
| --- | --- |
| Accueil, Nos créations, fiche article, pages légales | `app/Http/Controllers/PageController.php`, `app/Models/Article.php` |
| Formulaire de contact | `app/Http/Controllers/ContactController.php`, `app/Models/Message.php` |
| Visite 3D de l'accueil | `public/assets/js/workshop.js` (Three.js dans `public/assets/vendor/three/`) |
| Modèles 3D des articles, textures de bois | `public/assets/js/gallery.js`, `wood.js`, `wood-texture.js`, `wood-worker.js` |
| Connexion, inscription, codes, mot de passe oublié | `app/Http/Controllers/AuthController.php` |
| Anti-brute-force | `app/Models/LoginAttempt.php` et `config/rate.php` |
| Profil, mot de passe, double authentification | `app/Http/Controllers/ProfileController.php` |
| Panel : utilisateurs, mot de passe, e-mails, maintenance | `app/Http/Controllers/AdminController.php`, vues dans `resources/views/admin/` |
| Modules Articles, Catégories, Messages | `app/Http/Controllers/Admin{Article,Category,Message}Controller.php`, `app/Services/ImageStore.php`, vues dans `resources/views/admin/` |
| Module Base de données, purge de storage/tmp | `app/Http/Controllers/DatabaseController.php`, `app/Services/MaintenanceBase.php`, `config/maintenance.php` |
| Mode maintenance | `app/Http/Middleware/CheckForMaintenance.php` et `config/maintenance.php` |
| Envoi des e-mails | `app/Services/Mailer.php` |

| Méthode | Route | Rôle |
| --- | --- | --- |
| `POST` | `/api/contact` | Message du formulaire de contact |
| `GET` | `/api/me` | Utilisateur connecté |
| `POST` | `/api/auth/register`, `/api/auth/login`, `/api/auth/logout` | Compte |
| `POST` | `/api/auth/verify`, `/api/auth/resend` | Code reçu par e-mail |
| `POST` | `/api/auth/forgot-password`, `/api/auth/reset-password` | Mot de passe oublié |
| `POST` | `/api/profile`, `/api/profile/password`, `/api/profile/two-factor` | Profil, mot de passe, double authentification |
| `POST` | `/api/admin/...` | Actions du panel (rôle, suppression, mot de passe, SMTP, e-mail de test, maintenance) |

### 🗂️ Structure du code

```text
.
├── .htaccess               HTTPS forcé, dossiers sensibles refusés, tout le reste vers public/
├── helpers.php             app(), env(), config(), route(), view(), asset(), json(), csrfToken()…
├── bootstrap/app.php       Chargement des classes, Application, providers
├── core/                   Noyau du framework (zéro dépendance)
│   ├── Application.php     Conteneur + providers + run()
│   ├── Container.php       Services, singletons, injection par réflexion
│   ├── Facade.php          Accès statique aux services (Auth::user())
│   ├── Request.php         Requête HTTP (chemin, corps JSON ou formulaire, en-têtes, IP)
│   ├── Response.php        Réponses HTML, JSON, redirection
│   ├── Route.php           Une route (méthode, URL, middleware, nom)
│   ├── Router.php          Groupes, middleware, alias, dispatch
│   └── View.php            Templates : @extends, @section, @yield, @include
├── app/
│   ├── Http/
│   │   ├── Controllers/    Page, Contact, Auth, Profile, Admin, Database
│   │   ├── Middleware/     SecurityHeaders, HandleExceptions, StartSession, VerifyCsrfToken, CheckForMaintenance, Authenticate, RequireAdmin…
│   │   └── Kernel.php      Middleware globaux et alias
│   ├── Models/             Article, Category, Message, User, LoginAttempt, VerificationCode, AuditLog, Setting
│   ├── Providers/          App, Route, View
│   ├── Services/           Auth, Database, Mailer, Logger, Migrator, MaintenanceBase
│   └── Facades/            Auth, DB, Mail, Log
├── config/                 app, database, mail, admin, maintenance, rate
├── routes/web.php          Toutes les routes : site, espace client, panel, API
├── resources/
│   ├── app.css             Source Tailwind
│   └── views/              layouts/, partials/, admin/, emails/, errors/, pages publiques
├── public/                 index.php et assets (css, js, img, vendor/three)
├── storage/                Protégé : database/ (SQLite), logs/, tmp/ (vues compilées)
├── database/               Migrations (up / down) et données d'essai de l'énoncé
├── tests/                  Tests lancés par run.php sur storage/database/testing.sqlite
├── bin/                    migrate.bat, test.bat, coverage.bat, lint.bat, css.bat
└── docs/                   Décisions d'architecture et captures
```

### 🧰 Sous le capot

| Besoin | Solution |
| --- | --- |
| Serveur | WampServer : Apache 2.4, PHP 8.3 |
| Base de données | SQLite (fichier dans `storage/database/`) |
| Architecture | Framework MVC « maison », sans Composer ni dépendance |
| Styles | [Tailwind CSS 4](https://tailwindcss.com/), CSS généré par son exécutable autonome (`bin\css.bat`, sans Node) |
| Polices | Fraunces, Mona Sans et JetBrains Mono (Google Fonts) |
| Icônes | [Material Symbols](https://fonts.google.com/icons) |
| E-mails | Serveur [Stalwart](https://stalw.art/) auto-hébergé, en SMTP chiffré |
| 3D | [Three.js](https://threejs.org/) r170 (licence MIT), servi en local |
