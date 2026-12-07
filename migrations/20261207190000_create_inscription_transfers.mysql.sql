CREATE TABLE IF NOT EXISTS inscriptions_transferts (
    id              INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    inscription_id  INT NOT NULL,
    transfere_le    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    retour_le        DATETIME NULL,
    CONSTRAINT fk_inscriptions_transferts_inscription
        FOREIGN KEY (inscription_id) REFERENCES inscriptions(id) ON DELETE RESTRICT
);
