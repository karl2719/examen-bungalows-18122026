-- Migration 001 : paliers de remise de longue durée (R8)
-- 10 % à partir de 7 nuits, 15 % à partir de 14 nuits.
-- Les paliers sont lus par l'application (pas de valeurs en dur dans le code).

CREATE TABLE IF NOT EXISTS remise_longue_duree (
    min_nuits   INTEGER PRIMARY KEY, -- nombre minimum de nuits pour ce palier
    pourcentage INTEGER NOT NULL CHECK (pourcentage >= 0 AND pourcentage <= 100)
);

INSERT OR IGNORE INTO remise_longue_duree (min_nuits, pourcentage) VALUES
    (7, 10),
    (14, 15);
