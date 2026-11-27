-- Schéma imposé par l'énoncé du TP 3 : colonnes du catalogue et des messages en français.
-- date_creation par défaut à l'heure française : datetime('now') seul serait en UTC (1 à 2 h de décalage) ;
-- 'localtime' suit le fuseau du serveur (Europe/Paris sur le poste WAMP, TZ=Europe/Paris en intégration continue).
-- SQLite ne sait pas changer les valeurs par défaut d'une colonne : articles est reconstruite à l'identique de l'énoncé
-- (plus la colonne model des modèles 3D), les données sont recopiées. categories et messages sont seulement renommées.

-- migrate:up
CREATE TABLE articles_tp3 (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    categorie_id INTEGER NOT NULL REFERENCES categories(id),
    description TEXT NOT NULL DEFAULT '',
    prix REAL NOT NULL DEFAULT 0 CHECK (prix >= 0),
    disponible INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1)),
    image TEXT DEFAULT NULL,
    date_creation TEXT DEFAULT (datetime('now', 'localtime')),
    model TEXT NULL CHECK (model IN ('table', 'chaise', 'buffet', 'lampe', 'suspension', 'coupe', 'planche', 'etagere', 'tabouret'))
);

INSERT INTO articles_tp3 (id, nom, categorie_id, description, prix, disponible, image, date_creation, model)
SELECT id, name, category_id, description, price, available, image, created_at, model FROM articles;

DROP TABLE articles;

ALTER TABLE articles_tp3 RENAME TO articles;

CREATE INDEX articles_categorie ON articles (categorie_id);

CREATE INDEX articles_disponible_date ON articles (disponible, date_creation);

ALTER TABLE categories RENAME COLUMN name TO nom;

ALTER TABLE messages RENAME COLUMN name TO nom;

ALTER TABLE messages RENAME COLUMN created_at TO date_envoi;

ALTER TABLE messages ADD COLUMN lu INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0, 1));

-- migrate:down
ALTER TABLE messages DROP COLUMN lu;

ALTER TABLE messages RENAME COLUMN date_envoi TO created_at;

ALTER TABLE messages RENAME COLUMN nom TO name;

ALTER TABLE categories RENAME COLUMN nom TO name;

CREATE TABLE articles_tp2 (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    price REAL NOT NULL CHECK (price >= 0),
    image TEXT NULL,
    available INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0, 1)),
    created_at TEXT NOT NULL,
    model TEXT NULL CHECK (model IN ('table', 'chaise', 'buffet', 'lampe', 'suspension', 'coupe', 'planche')),
    FOREIGN KEY (category_id) REFERENCES categories (id)
);

INSERT INTO articles_tp2 (id, category_id, name, description, price, image, available, created_at, model)
SELECT id, categorie_id, nom, description, prix, image, disponible, COALESCE(date_creation, datetime('now', 'localtime')),
    CASE WHEN model IN ('etagere', 'tabouret') THEN NULL ELSE model END
FROM articles;

DROP TABLE articles;

ALTER TABLE articles_tp2 RENAME TO articles;

CREATE INDEX articles_category ON articles (category_id);

CREATE INDEX articles_available_created ON articles (available, created_at);
