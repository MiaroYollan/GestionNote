ALTER TABLE jetons_verification_email ADD COLUMN email_a_verifier TEXT NOT NULL DEFAULT '';

UPDATE jetons_verification_email
SET email_a_verifier = (SELECT email FROM utilisateurs WHERE utilisateurs.id = jetons_verification_email.utilisateur_id)
WHERE email_a_verifier = '';
