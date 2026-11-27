# ✅ Liste de contrôle avant de rendre (TP 3)

Chaque point indique **où le montrer** pendant la démonstration et **quel test automatique le prouve** (`bin\test.bat`).
Site local : http://localhost/cfai-tp3/ · Panel : http://localhost/cfai-tp3/admin (compte administrateur de test de la base locale).

## Site vitrine

- [x] **Le site vitrine s'affiche correctement (Accueil, Nos créations, Fiche article, Contact).**
  - Montrer : `/`, `/creations`, `/article/1`, `/contact`.
  - Tests : `PageTest`, `CatalogTest`, `ContactTest`.
- [x] **L'Accueil affiche les 3 dernières créations disponibles lues depuis la base.**
  - Montrer : section « Nos dernières créations » en bas de l'accueil (et la visite 3D qui présente toutes les créations disponibles).
  - Code : `PageController::home()` → `Article::latest(3)` (`WHERE a.disponible = 1 ORDER BY a.date_creation DESC LIMIT ?`).
  - Test : `CatalogTest` « l'accueil présente les 3 dernières créations disponibles ».
- [x] **« Nos créations » affiche les articles disponibles stockés dans SQLite, avec un filtre par catégorie, une recherche et un tri par prix fonctionnels.**
  - Montrer : `/creations?categorie=1&recherche=ab&tri=prix-decroissant` (les paramètres sont dans l'URL : traitement côté serveur).
  - Code : `Article::search()` construit une requête préparée ; le tri est choisi dans une liste fixe (`Article::SORTS`).
  - Tests : `CatalogTest` (filtre, recherche, tri, combinaison, injection SQL sans effet).
- [x] **Chaque article dispose d'une fiche détaillée accessible par sa propre URL.**
  - Montrer : `/article/1` ; un article indisponible ou inconnu donne une page 404.
  - Test : `CatalogTest` « chaque article disponible a sa fiche ».
- [x] **La catégorie affichée provient d'une jointure entre articles et categories.**
  - Montrer : `app/Models/Article.php`, constante `QUERY` : `JOIN categories c ON c.id = a.categorie_id` ; renommer une catégorie dans le panel change le nom partout.
  - Tests : `CatalogTest`, `AdminCatalogTest` (renommage visible sur le site), `MigrationTest` (clé étrangère vérifiée).
- [x] **Le formulaire de contact enregistre le message dans SQLite.**
  - Montrer : envoyer un message sur `/contact` (retour vert), puis le retrouver dans **Admin → Messages**.
  - Tests : `ContactTest`, `FormTest` (sans JavaScript).

## Panel d'administration

- [x] **Le panel contient les 4 modules du TP 2, toujours fonctionnels.**
  - Montrer : Admin → Utilisateurs, Mot de passe, E-mails, Maintenance.
  - Tests : `AdminTest`, `LoginTest` (anti-brute-force), `PasswordTest`, `JourneyTest`.
- [x] **Le module « Base de données » affiche l'état, détecte les erreurs (intégrité et clés étrangères) et optimise la base avec feedback.**
  - Montrer : Admin → Base de données (taille via `filesize()`, `PRAGMA page_count`, tables et lignes, `integrity_check`, `foreign_key_check`, bouton « Optimiser la base » = `VACUUM` + `ANALYZE` puis message vert).
  - Code : `app/Services/MaintenanceBase.php`, `app/Http/Controllers/DatabaseController.php`.
  - Tests : `AdminTest` (état, clé étrangère cassée affichée en rouge, optimisation).
- [x] **Le module « Articles » permet la création, la modification, la bascule de disponibilité et la suppression (avec modale) d'un article.**
  - Montrer : Admin → Articles (liste avec total, recherche, filtre) → « Nouvel article », « Modifier » (formulaire pré-rempli), pastille disponible / indisponible, « Supprimer ».
  - Validation : nom obligatoire, catégorie de la liste, prix numérique positif (virgule acceptée), image JPEG / PNG / WebP de 2 Mo maximum.
  - Tests : `AdminCatalogTest`.
- [x] **Le module « Messages de contact » liste les messages, permet de les marquer comme lus et de les supprimer (avec modale).**
  - Montrer : Admin → Messages (nom, e-mail, extrait, date, compteur et pastille des non lus) ; ouvrir un message le marque comme lu.
  - Tests : `AdminCatalogTest`.
- [x] **Une action destructive (suppression d'article ou de message) est confirmée par une fenêtre avant exécution.**
  - Montrer : cliquer « Supprimer » ; la fenêtre de confirmation est la même que pour la suppression d'un utilisateur (attribut `data-confirm`, `app.js`).
  - Tests : `AdminCatalogTest` (présence de la confirmation).
- [x] **Les modales et messages sont cohérents avec le reste de l'application.**
  - Montrer : même charte partout ; succès en vert, erreur en rouge (bandeau du panel et messages sous les formulaires).
- [x] **La purge « storage/tmp » ne supprime pas la base SQLite.**
  - Montrer : Admin → Maintenance → « Purger storage/tmp (N) » ; la base est dans `storage/database` et les sauvegardes dans `storage/backups`, hors du dossier purgé.
  - En plus : Maintenance → Système, Journaux (journal de connexion) et Sauvegarde (copie téléchargeable de la base).
  - Test : `AdminTest` « la purge de storage/tmp vide les fichiers temporaires mais jamais la base SQLite ».

## Sécurité

- [x] **Sans être connecté, les pages du panel d'administration sont inaccessibles (redirection vers la page de connexion).**
  - Montrer : ouvrir `/admin` en navigation privée → `/login`. Un compte non administrateur reçoit une erreur 403.
  - Code : middleware `auth` et `admin` sur le groupe `/admin` dans `routes/web.php`.
  - Tests : `AdminTest`, `AdminCatalogTest`, `PageTest`.
- [x] **La base SQLite n'est pas accessible directement depuis le navigateur.**
  - Montrer : http://localhost/cfai-tp3/storage/database/database.sqlite → **403 Forbidden** (`.htaccess` racine et `storage/.htaccess`).
  - Test : `MigrationTest` (base rangée dans `storage/database`, hors de `public/`).

## Architecture MVC

- [x] **Expliquer le rôle des trois couches du modèle MVC et montrer comment l'application est organisée.**
  - **Modèle** (`app/Models/`) : les données et tout le SQL, en requêtes préparées (`Article`, `Category`, `Message`…).
  - **Vue** (`resources/views/`) : l'affichage seul, site vitrine et panel (`admin/`) séparés.
  - **Contrôleur** (`app/Http/Controllers/`) : reçoit la route, appelle le modèle, choisit la vue.
  - Parcours d'une requête : `.htaccess` → `public/index.php` → `bootstrap/app.php` → `Kernel` (middleware) → `routes/web.php` → contrôleur → modèle → vue. Détails dans le [README](README.md#️-comment-ça-marche--le-modèle-mvc) et [AGENTS.md](AGENTS.md).
- [ ] **Vous pouvez montrer et expliquer chaque point de contrôle.** *(à cocher par vous après la répétition de la démonstration)*
