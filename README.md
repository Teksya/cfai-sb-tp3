# 🎮 Spawnly (cfai-sb-tp3)

Bienvenue sur le dépôt de **Spawnly**, un site de location de serveurs de jeux (Minecraft, Valheim, Rust, Counter-Strike 2, ARK, Palworld) réalisé en PHP pour le CFAI, réorganisé pour le TP 3 selon le modèle MVC d'un framework « maison », avec une base SQLite.

> 🦖 Le design s'inspire du nouveau site de [Pterodactyl](https://pterodactyl.io/) : fond sombre, bordures fines, données en police mono, pastilles de statut lumineuses. Tout le code est écrit pour ce projet.

| Où ? | Quoi ? |
| --- | --- |
| [Ce dépôt](https://github.com/Teksya/cfai-sb-tp3) | Le code du site |
| http://localhost/cfai-tp3/ | Le site en local, avec WampServer |
| [AGENTS.md](AGENTS.md) | Les règles du projet : KISS, sécurité, architecture MVC, exigences du TP 3 |
| [database/](database/) | Les migrations de la base et les 6 offres de démo (`seed.sql`) |
| [DOCUMENTATION.md](DOCUMENTATION.md) | La documentation technique et les limites connues (TP 2bis) |
| [TODO_LIST.md](TODO_LIST.md) | Le plan d'améliorations P0 / P1 / P2 par jalons (TP 2bis) |
| [PROMPTS.md](PROMPTS.md) | Les consignes données à l'agent IA (TP 2bis) |

### 📚 Concept du projet

Un client choisit un serveur dans le catalogue, crée son compte, puis loue le serveur de 1 à 12 mois. Son espace lui montre ses locations, l'adresse de connexion à donner à ses amis, le temps restant, et lui permet de résilier en un clic.

> 🧪 C'est un projet d'école : le paiement est simulé et les serveurs n'existent pas. Les adresses de connexion se terminent en `.spawnly.test`, un domaine réservé qui ne mène nulle part.

### 🚀 Fonctionnalités

- **Catalogue** : 6 offres avec processeur, mémoire, stockage, joueurs max, port et datacenter. Recherche instantanée par jeu ou par ville.
- **Stock** : chaque offre a un nombre de serveurs. Une location en prend un, une résiliation le rend. « Rupture de stock » quand il n'en reste plus.
- **Inscription et connexion** sur une seule page, avec des onglets.
- **Code par e-mail** à 6 chiffres pour confirmer l'adresse à l'inscription. Il expire en 10 minutes, avec 5 essais maximum et un renvoi par minute au plus.
- **Mot de passe oublié** : un code par e-mail, puis le nouveau mot de passe. La réponse est la même que l'adresse existe ou non.
- **Double authentification** par e-mail, activable dans le profil.
- **Profil** : modifier son nom et son mot de passe.
- **Locations** : détail avec adresse de connexion à copier, barre de progression de la période, prix mensuel × durée, et résiliation.
- **Espace client** : locations actives, total dépensé, prochaine échéance.
- **E-mails** par le serveur SMTP Stalwart, réglé dans le panel : code, bienvenue, confirmation de location, résiliation.
- **Panel admin** (`/admin`, comptes au rôle `admin`) avec quatre modules :
  - **Utilisateurs** : liste des comptes, passage admin / utilisateur, suppression d'un compte sans location ;
  - **Mot de passe** : définir un nouveau mot de passe pour un utilisateur ;
  - **E-mails** : configuration du serveur SMTP (le mot de passe n'est jamais réaffiché) et e-mail de test ;
  - **Maintenance** : fermer le site aux visiteurs avec un message ; connexion et administrateurs restent ouverts.
  
  Chaque action est inscrite dans le journal d'audit.
- **Thème sombre et clair** : suit le réglage du système, bascule dans l'en-tête, choix mémorisé dans le navigateur.
- **Animations de l'accueil** :
  - la console s'écrit ligne par ligne ;
  - les compteurs montent ;
  - les jeux défilent en bande ;
  - les sections apparaissent au défilement ;
  - une rue en pixel art isométrique illustre l'isolation des serveurs (voir plus bas).
- **Accessibilité** : les animations sont coupées avec `prefers-reduced-motion`, le site est utilisable au clavier et s'affiche sur mobile.

### 🏘️ « Voisins bruyants, sous contrôle »

Trois maisons représentent trois serveurs. La fête passe de l'une à l'autre toutes les 9 secondes, ou au clic. La maison qui reçoit la fête monte à son quota de processeur, tandis que les jauges de ses voisines restent au repos.

- Scène en pixel art isométrique, dessinée sur un `<canvas>` de 224 × 156 px puis agrandie avec `image-rendering: pixelated`.
- Maisons tirées au hasard à chaque chargement : taille, étages, fenêtres, couleurs, cheminée, buissons.
- La fête se voit de l'intérieur : vitres colorées, éclats de boule à facettes, silhouettes qui dansent.
- Nuit étoilée en thème sombre, plein jour en thème clair.
- L'animation s'arrête quand la scène n'est plus à l'écran.

### 📸 Aperçu

| Accueil | Voisins bruyants |
| :---: | :---: |
| <img src="docs/screenshots/accueil.jpg" width="400" alt="Accueil de Spawnly"> | <img src="docs/screenshots/voisins-bruyants.jpg" width="400" alt="Rue isométrique des voisins bruyants"> |
### 🔍 Jusqu'où va le projet

- Le panel ne gère pas encore le catalogue : le stock se modifie directement dans la base (`servers.stock`).
- Le premier administrateur se crée dans la base : `UPDATE users SET role = 'admin' WHERE email = '…';`.
- On ne peut pas encore changer d'adresse e-mail.
- La résiliation est immédiate et sans remboursement, puisque le paiement est simulé.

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
   - stock vérifié et location créée dans une même transaction (`BEGIN IMMEDIATE`) ;
   - une location n'est visible que par son propriétaire.
8. **E-mails** : `app/Services/Mailer.php` parle directement en SMTP chiffré au serveur Stalwart, sans librairie.

| Où trouver… | Fichier |
| --- | --- |
| Accueil, catalogue, pages légales | `app/Http/Controllers/PageController.php` |
| Connexion, inscription, codes, mot de passe oublié | `app/Http/Controllers/AuthController.php` |
| Anti-brute-force | `app/Models/LoginAttempt.php` et `config/rate.php` |
| Profil, mot de passe, double authentification | `app/Http/Controllers/ProfileController.php` |
| Locations | `app/Http/Controllers/RentalController.php` et `app/Models/Rental.php` |
| Panel : utilisateurs, mot de passe, e-mails, maintenance | `app/Http/Controllers/AdminController.php`, vues dans `resources/views/admin/` |
| Mode maintenance | `app/Http/Middleware/CheckForMaintenance.php` et `config/maintenance.php` |
| Envoi des e-mails | `app/Services/Mailer.php` |

| Méthode | Route | Rôle |
| --- | --- | --- |
| `GET` | `/api/servers`, `/api/servers/{id}` | Catalogue et stock disponible |
| `GET` | `/api/me` | Utilisateur connecté |
| `POST` | `/api/auth/register`, `/api/auth/login`, `/api/auth/logout` | Compte |
| `POST` | `/api/auth/verify`, `/api/auth/resend` | Code reçu par e-mail |
| `POST` | `/api/auth/forgot-password`, `/api/auth/reset-password` | Mot de passe oublié |
| `GET` / `POST` | `/api/rentals` | Mes locations / louer un serveur |
| `GET` | `/api/rentals/{id}` | Détail d'une location |
| `POST` | `/api/rentals/{id}/cancel` | Résilier |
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
│   │   ├── Controllers/    Page, Auth, Profile, Rental, Server, Admin
│   │   ├── Middleware/     SecurityHeaders, HandleExceptions, StartSession, VerifyCsrfToken, CheckForMaintenance, Authenticate, RequireAdmin…
│   │   └── Kernel.php      Middleware globaux et alias
│   ├── Models/             User, Server, Rental, LoginAttempt, VerificationCode, AuditLog, Setting
│   ├── Providers/          App, Route, View
│   ├── Services/           Auth, Database, Mailer, Logger, Migrator
│   └── Facades/            Auth, DB, Mail, Log
├── config/                 app, database, mail, admin, maintenance, rate
├── routes/web.php          Toutes les routes : site, espace client, panel, API
├── resources/
│   ├── app.css             Source Tailwind
│   └── views/              layouts/, partials/, admin/, emails/, errors/, pages publiques
├── public/                 index.php et assets (css, js)
├── storage/                Protégé : database/ (SQLite), logs/, tmp/ (vues compilées)
├── database/               Migrations (up / down) et offres de démo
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
| Polices | Mona Sans et JetBrains Mono (Google Fonts) |
| Icônes | [Material Symbols](https://fonts.google.com/icons) |
| E-mails | Serveur [Stalwart](https://stalw.art/) auto-hébergé, en SMTP chiffré |
| Animations | JavaScript sans librairie et `<canvas>` 2D |
