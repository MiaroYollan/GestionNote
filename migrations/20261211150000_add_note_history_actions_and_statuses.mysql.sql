ALTER TABLE historique_notes ADD COLUMN action VARCHAR(20) NOT NULL DEFAULT 'MODIFICATION';
ALTER TABLE historique_notes ADD COLUMN ancien_statut VARCHAR(30) NULL;
ALTER TABLE historique_notes ADD COLUMN nouveau_statut VARCHAR(30) NULL;

UPDATE historique_notes
SET ancien_statut = CASE WHEN ancien_absent = 1 THEN 'Absent' WHEN ancienne_valeur IS NULL THEN 'Non noté' ELSE 'Noté' END,
    nouveau_statut = CASE WHEN nouvel_absent = 1 THEN 'Absent' WHEN nouvelle_valeur IS NULL THEN 'Non noté' ELSE 'Noté' END;

INSERT INTO historique_notes (note_id, action, nouvelle_valeur, nouvel_absent, nouveau_statut, modifie_par, modifie_le)
SELECT n.id, 'CREATION', n.valeur, n.absent,
       CASE WHEN n.absent = 1 THEN 'Absent' WHEN n.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END,
       n.saisi_par, n.cree_le
FROM notes n
LEFT JOIN historique_notes h ON h.note_id = n.id AND h.action = 'CREATION'
WHERE h.id IS NULL;

CREATE TRIGGER trg_notes_historique_insert AFTER INSERT ON notes FOR EACH ROW INSERT INTO historique_notes (note_id, action, nouvelle_valeur, nouvel_absent, ancien_statut, nouveau_statut, modifie_par) VALUES (NEW.id, 'CREATION', NEW.valeur, NEW.absent, 'Non noté', CASE WHEN NEW.absent = 1 THEN 'Absent' WHEN NEW.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END, NEW.saisi_par);
CREATE TRIGGER trg_notes_historique AFTER UPDATE ON notes FOR EACH ROW INSERT INTO historique_notes (note_id, action, ancienne_valeur, nouvelle_valeur, ancien_absent, nouvel_absent, ancien_statut, nouveau_statut, modifie_par) SELECT OLD.id, 'MODIFICATION', OLD.valeur, NEW.valeur, OLD.absent, NEW.absent, CASE WHEN OLD.absent = 1 THEN 'Absent' WHEN OLD.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END, CASE WHEN NEW.absent = 1 THEN 'Absent' WHEN NEW.valeur IS NULL THEN 'Non noté' ELSE 'Noté' END, COALESCE(NEW.modifie_par, OLD.modifie_par, NEW.saisi_par) WHERE NOT (OLD.valeur <=> NEW.valeur) OR OLD.absent <> NEW.absent;
