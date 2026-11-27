# AGENTS.md

Règles pour tout agent IA (Claude, Codex, Copilot…) qui travaille sur ce dépôt.

## Principe directeur : KISS

Keep It Simple, Stupid. La solution la plus simple qui fonctionne est la bonne. Pas d'abstraction « au cas où ».

## Règles de base

1. **Pas de fonctions partout**
   - On n'extrait une fonction qu'à partir de la 3ᵉ répétition, ou si elle rend le code nettement plus clair.
   - Trois lignes lisibles valent mieux qu'une fonction appelée une seule fois.
   - Pas de couches, classes ou helpers génériques sans besoin réel.

2. **Pas de régression**
   - Ne jamais casser ce qui fonctionne.
   - Modifier uniquement ce qui est demandé, pas de refactoring opportuniste.
   - Vérifier que tout marche (page affichée, formulaires, requêtes SQL) avant de dire « terminé ».

3. **Pas de commentaires stupides**
   - Le code doit se comprendre sans commentaire.
   - Un commentaire explique le *pourquoi*, jamais le *quoi*.
   - Interdit : paraphraser le code (`// incrémente i`), laisser du code commenté.

4. **Un code lisible**
   - Noms explicites, pas d'abréviations obscures.
   - Peu d'imbrication : préférer le retour anticipé.
   - Respecter le style du code existant.

5. **Pas de nouvelle dépendance sans accord**
   - Aucune librairie, framework ou CDN ajouté sans validation préalable.
   - Seule dépendance validée : **Three.js r170** (licence MIT), copiée dans `public/assets/vendor/three/` et servie par le site (la CSP interdit les CDN de scripts).

6. **Pas de code mort**
   - Aucun `var_dump`, `print_r`, `die`, `console.log` de debug laissé.
   - Pas de variables, fonctions, fichiers ou imports inutilisés.

7. **Pas d'erreurs avalées**
   - Jamais de `catch` vide ni d'opérateur `@` pour masquer une erreur.
   - Une erreur est soit traitée, soit affichée clairement.

8. **Sécurité**
   - Aucun identifiant ni mot de passe dans le code versionné : ils vont dans un fichier de config ignoré par git, avec un exemple versionné (ex. `config.example.php`).
   - Requêtes SQL uniquement via requêtes préparées (PDO), jamais de concaténation de variables.
   - Toute donnée affichée passe par `htmlspecialchars()`.

## Langue

- Code (variables, fonctions, fichiers, tables SQL) : anglais. **Exception imposée par l'énoncé du TP 3** : les colonnes de `categories`, `articles` et `messages` sont en français (`nom`, `categorie_id`, `prix`, `disponible`, `date_creation`, `lu`, `date_envoi`), à l'identique du schéma de l'énoncé ; les clés PHP lues dans ces tables suivent ces noms (`$article['nom']`, `categorie_nom` pour la jointure).
- Commits, documentation, textes du site : français.

## Commits

- Petits et ciblés : un commit = une modification cohérente.
- Format : `type: description courte` avec `feat`, `fix`, `refactor`, `style`, `docs`, `chore`.
  - Ex. `feat: ajoute le formulaire de contact`

## Stack & commandes

- **Stack** : WAMP (Windows, Apache, PHP) via WampServer, base **SQLite** (extension `pdo_sqlite`, aucun serveur de base).
- **Versions** : PHP 8.3.28, Apache 2.4.65.
- **Lancer le site** : démarrer WampServer (icône verte), puis ouvrir http://localhost/cfai-tp3/. Le dossier `C:\wamp64\www\cfai-tp3` est un lien vers la racine du projet ; le `.htaccess` racine ne laisse passer que `public/`.
- **Base de données** : fichier `storage/database/database.sqlite` (ignoré par git). Migrations versionnées dans `database/migrations/` (une section `-- migrate:up` et une `-- migrate:down` par fichier), démo dans `database/seed.sql`. Commandes : `bin\migrate.bat` (applique les migrations en attente), `bin\migrate.bat seed`, `bin\migrate.bat rollback`, `bin\migrate.bat fresh` (destructif). Tout changement de schéma passe par une nouvelle migration, jamais par la modification d'une migration déjà appliquée. Les dates sont écrites par PHP (heure de Paris), jamais par `CURRENT_TIMESTAMP` (UTC dans SQLite).
- **Config** : un fichier par sujet dans `config/` (`app`, `database`, `mail`, `admin`, `maintenance`, `rate`), lu avec `config('fichier.clé')`. Les valeurs propres au poste vont dans `.env` (ignoré par git), à créer depuis `.env.example`. `.env.testing` surcharge `.env` pendant les tests.
- **E-mails** : serveur **Stalwart** auto-hébergé, en SMTP chiffré (`mail.olivier-dutoit.fr`, port 465, SSL/TLS). Le serveur, l'identifiant et le mot de passe se règlent dans le panel (module E-mails) et sont gardés dans la table `settings`, jamais dans le code. Client SMTP natif dans `app/Services/Mailer.php` (pas de librairie). Sans serveur réglé, aucun mail ne part : son contenu est écrit dans `storage/logs/app-AAAA-MM-JJ.log`.
- **Journal** : le service `Logger` (façade `Log`) écrit dans `storage/logs/` (un fichier par jour, ignoré par git).
- **Tests** : `bin\test.bat` (base `storage/database/testing.sqlite`, serveur PHP intégré), `bin\coverage.bat` (couverture de `app/` et `core/`, seuil 60 %), `bin\lint.bat` (`php -l` sur tout le projet). Tout correctif ou nouvelle fonction est accompagné d'un test.

## Architecture MVC (framework « maison »)

Toute nouvelle fonctionnalité respecte ce modèle ; ne pas introduire d'autre organisation.

- **Requête** : `.htaccess` racine → `public/index.php` → `bootstrap/app.php` (chargement des classes, `Application`, providers) → `App\Http\Kernel` (middleware globaux) → `Core\Router` (middleware de la route) → contrôleur → `Response`.
- `core/` : noyau sans dépendance. `Application` (hérite de `Container`), `Container` (singletons, injection par réflexion), `Facade`, `Request`, `Response`, `Route`, `Router` (groupes, middleware, alias, noms), `View` (`@extends`, `@section`/`@endsection`, `@yield`, `@include`), `HttpResponseException` (retour anticipé de `json()`/`redirect()`).
- `app/Http/Controllers/` : **chaque page et chaque action** passe par un contrôleur (`Page` : accueil, Nos créations, fiche article ; `Contact` ; `Auth` ; `Profile` ; `Admin` ; `AdminArticle`, `AdminCategory`, `AdminMessage` : CRUD du catalogue et messages ; `Database` : module Base de données). Après une action du panel, `redirectWithMessage()` renvoie vers la liste avec un message vert ; une erreur part en 422 et s'affiche en rouge sous le formulaire. Le contrôleur lit la `Request` (injectée), appelle les modèles, renvoie `view(...)` ou `json(...)`.
- `app/Http/Middleware/` : `SecurityHeaders`, `HandleExceptions`, `StartSession`, `VerifyCsrfToken`, `CheckForMaintenance` (globaux, dans `Kernel`) ; `auth`, `admin`, `guest` (par route).
- `app/Models/` : **tout le SQL**, en requêtes préparées. Aucune requête dans une vue ni dans un contrôleur. Catalogue : `Category`, `Article` (catégorie lue par jointure `JOIN categories`, articles indisponibles exclus du site), `Message` (formulaire de contact, colonne `lu`). Données d'essai de l'énoncé : 4 catégories (Meuble, Luminaire, Objet, Décoration) et 5 articles.
- `app/Services/` : logique métier et outils (`Auth`, `Database`, `Mailer`, `Logger`, `Migrator`, `MaintenanceBase` : état, contrôles, VACUUM/ANALYZE de la base et purge de `storage/tmp` ; `ImageStore` : images des articles, type vérifié dans le contenu, nom aléatoire `upload-…`, ignorées par git), accessibles par les façades de `app/Facades/` (`Auth`, `DB`, `Mail`, `Log`).
- `app/Providers/` : `AppServiceProvider` (services), `RouteServiceProvider` (charge `routes/web.php`), `ViewServiceProvider` (données du layout : utilisateur, admin, nonce CSP).
- `routes/web.php` : **toutes** les routes (site, espace client, panel `/admin`, API `/api`).
- `resources/views/` : `layouts/app.php`, `partials/`, `admin/` (panel), `emails/`, `errors/`, pages publiques. Une vue affiche, elle ne calcule pas : pas d'appel à la base, à la session ni aux services.
- `storage/` : `database/` (SQLite), `logs/`, `tmp/` (vues compilées). Protégé par `.htaccess`. La purge de `storage/tmp` ne touche jamais `storage/database`.
- `helpers.php` : `app()`, `env()`, `config()`, `request()`, `view()`, `json()`, `redirect()`, `route()`, `url()`, `asset()`, `e()`, `price()`, `csrfToken()`, `flash()`.
- `tests/` : `run.php` (lanceur), `helpers.php` (assertions, client HTTP de test), `*Test.php`.
- Front : `public/assets/js/app.js` (formulaires, API, thème, onglets, apparition au défilement), `workshop.js` (visite 3D de l'accueil pilotée par le scroll : travail du bois puis salle d'exposition des créations disponibles ; masquée sans WebGL ou avec `prefers-reduced-motion`, les sections `[data-tour-fallback]` prennent alors le relais), `gallery.js` (modèles 3D des articles dans les cartes et la fiche, un seul contexte WebGL pour toute la page), `wood.js` (matériaux, modèles de meubles, copeaux), `wood-texture.js` + `wood-worker.js` (textures de bois peintes dans un Web Worker pour ne pas figer la page). Chaque article a un modèle 3D (`articles.model` : table, chaise, buffet, lampe, suspension, coupe, planche, etagere, tabouret) ; l'image (`public/assets/img/articles/`) sert de secours. Tout nouveau type de modèle s'ajoute dans `MODELS` (wood.js) **et** dans la contrainte CHECK, par une nouvelle migration. Tailwind CSS v4 généré à l'avance (`resources/app.css` → `public/assets/css/app.css`, versionné) par `bin\css.bat` avec l'exécutable autonome `bin\tailwindcss.exe` (non versionné) ; relancer `bin\css.bat` après tout ajout de classe. Aucun style en ligne (CSP).
- Charte de L'Atelier du Gier : bois, terre et crème. Thème crème par défaut et thème « noyer » sombre (variables CSS + `data-theme` sur `<html>`, choix mémorisé dans `localStorage`), titres en Fraunces (serif). Couleurs et composants (`.btn`, `.card`, `.input`, `.status-dot`…) définis dans `resources/app.css`, communs au site vitrine et au panel.

## Exigences du TP 3 (évalué)

- Aucune régression dans les modules du TP 2 (site, connexion, anti-brute-force, e-mails, mot de passe, utilisateurs, maintenance) ; tester sur des données d'essai.
- Base relationnelle : la catégorie d'un article est obtenue par **jointure** (clé étrangère), jamais recopiée en clair.
- Module « Articles » : CRUD complet (création, lecture, modification, suppression) dans le panel.
- Listes du site vitrine (filtre par catégorie, recherche, tri par prix) traitées **côté serveur**, en requêtes préparées.
- Toute action destructive ou irréversible (suppression d'un article ou d'un message) passe par une **fenêtre de confirmation**.
- Chaque action donne un retour visuel : succès en vert, erreur en rouge.
- Même charte (couleurs, boutons, espacements) sur le site vitrine et le panel.
- Les articles indisponibles ne s'affichent pas sur le site vitrine.
- La base SQLite survit à la purge « storage/tmp » du module Maintenance.
