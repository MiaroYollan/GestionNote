CREATE TABLE IF NOT EXISTS jetons_verification_email (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT NOT NULL UNIQUE,
    jeton_hash      CHAR(64) NOT NULL UNIQUE,
    expire_le       DATETIME NOT NULL,
    cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jetons_verification_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
