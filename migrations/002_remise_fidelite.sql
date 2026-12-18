-- Migration 002 : paliers de remise de fidélité (R9)
-- 5 % à partir de 2 séjours terminés, 8 % à partir de 5 séjours terminés.
-- bloque_si_haute_saison = 1 : la remise ne s'applique pas si une nuit est en haute saison.
-- Les paliers/conditions sont lus par l'application (pas de valeurs en dur dans le code).

CREATE TABLE IF NOT EXISTS remise_fidelite (
    min_sejours            INTEGER PRIMARY KEY, -- nombre minimum de séjours terminés
    pourcentage            INTEGER NOT NULL CHECK (pourcentage >= 0 AND pourcentage <= 100),
    bloque_si_haute_saison INTEGER NOT NULL DEFAULT 1 CHECK (bloque_si_haute_saison IN (0, 1))
);

INSERT OR IGNORE INTO remise_fidelite (min_sejours, pourcentage, bloque_si_haute_saison) VALUES
    (2, 5, 1),
    (5, 8, 1);
