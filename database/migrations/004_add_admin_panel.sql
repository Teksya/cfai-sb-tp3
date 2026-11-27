-- Panel d'administration : rôle des comptes et réglages du site (mode maintenance, serveur SMTP).
-- Une ligne absente de settings vaut « désactivé » : rien à insérer ici.

-- migrate:up
ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin'));

CREATE TABLE settings (
    name TEXT PRIMARY KEY,
    value TEXT NOT NULL
);

-- migrate:down
DROP TABLE settings;

ALTER TABLE users DROP COLUMN role;
