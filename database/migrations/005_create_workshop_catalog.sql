-- L'Atelier du Gier : le catalogue de l'ébénisterie remplace la location de serveurs de jeux.
-- La catégorie d'un article est une clé étrangère : son nom est lu par jointure, jamais recopié dans articles.

-- migrate:up
DROP TABLE rentals;

DROP TABLE servers;

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE articles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    price REAL NOT NULL CHECK (price >= 0),
    image TEXT NULL,
    available INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0, 1)),
    created_at TEXT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories (id)
);

CREATE INDEX articles_category ON articles (category_id);

CREATE INDEX articles_available_created ON articles (available, created_at);

-- Messages laissés par le formulaire de contact du site vitrine.
CREATE TABLE messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    message TEXT NOT NULL,
    created_at TEXT NOT NULL
);

-- migrate:down
DROP TABLE messages;

DROP TABLE articles;

DROP TABLE categories;

CREATE TABLE servers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    game TEXT NOT NULL,
    icon TEXT NOT NULL,
    description TEXT NOT NULL,
    cpu TEXT NOT NULL,
    ram_gb INTEGER NOT NULL,
    storage_gb INTEGER NOT NULL,
    datacenter TEXT NOT NULL,
    port INTEGER NOT NULL,
    slots INTEGER NOT NULL,
    price_per_month REAL NOT NULL,
    stock INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE rentals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    server_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    total_price REAL NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'cancelled')),
    cancelled_at TEXT NULL,
    FOREIGN KEY (server_id) REFERENCES servers (id),
    FOREIGN KEY (user_id) REFERENCES users (id)
);

CREATE INDEX rentals_availability ON rentals (server_id, status, end_date);

CREATE INDEX rentals_user_start ON rentals (user_id, start_date);
