CREATE TABLE IF NOT EXISTS inscriptions_transferts (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    inscription_id  INTEGER NOT NULL REFERENCES inscriptions(id) ON DELETE RESTRICT,
    transfere_le    TEXT NOT NULL DEFAULT (datetime('now')),
    retour_le        TEXT
);
