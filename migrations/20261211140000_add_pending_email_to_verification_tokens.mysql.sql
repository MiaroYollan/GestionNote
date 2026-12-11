ALTER TABLE jetons_verification_email ADD COLUMN email_a_verifier VARCHAR(254) NOT NULL DEFAULT '';

UPDATE jetons_verification_email
JOIN utilisateurs ON utilisateurs.id = jetons_verification_email.utilisateur_id
SET jetons_verification_email.email_a_verifier = utilisateurs.email
WHERE jetons_verification_email.email_a_verifier = '';
