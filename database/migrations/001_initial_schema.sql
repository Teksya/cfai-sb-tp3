-- Schéma initial (SQLite). Les dates sont du texte « AAAA-MM-JJ HH:MM:SS » écrit par PHP, à l'heure de Paris :
-- CURRENT_TIMESTAMP de SQLite est en UTC et fausserait les comparaisons.

-- migrate:up
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    email_verified_at TEXT NULL,
    two_factor_enabled INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);

CREATE TABLE verification_codes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    purpose TEXT NOT NULL CHECK (purpose IN ('register', 'login', 'reset_password')),
    code_hash TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- Échecs de connexion, pour freiner les attaques par force brute.
-- L'e-mail est stocké sous forme d'empreinte SHA-256 : longueur fixe et pas d'adresse en clair.
CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    ip_address TEXT NOT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX login_attempts_email ON login_attempts (email_hash, created_at);

CREATE INDEX login_attempts_ip ON login_attempts (ip_address, created_at);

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

-- migrate:down
DROP TABLE login_attempts;
DROP TABLE verification_codes;
DROP TABLE rentals;
DROP TABLE servers;
DROP TABLE users;
