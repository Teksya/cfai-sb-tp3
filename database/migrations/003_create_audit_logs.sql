-- Journal des actions sensibles. ON DELETE SET NULL : la trace reste, anonymisée, si le compte est supprimé.

-- migrate:up
CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    action TEXT NOT NULL,
    details TEXT NULL,
    ip_address TEXT NOT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);

CREATE INDEX audit_logs_user_created ON audit_logs (user_id, created_at);

-- migrate:down
DROP TABLE audit_logs;
