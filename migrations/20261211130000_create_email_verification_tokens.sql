CREATE TABLE IF NOT EXISTS jetons_verification_email (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL UNIQUE REFERENCES utilisateurs(id) ON DELETE CASCADE,
    jeton_hash      TEXT    NOT NULL UNIQUE,
    expire_le       TEXT    NOT NULL,
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS ix_jetons_verification_user ON jetons_verification_email(utilisateur_id);
