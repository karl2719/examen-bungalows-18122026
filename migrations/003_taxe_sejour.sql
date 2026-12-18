-- Migration 003 : paramètres de la taxe de séjour (R11)
-- 2 000 Ar par adulte et par nuit, comptée sur les 7 premières nuits seulement.
-- Les enfants sont exonérés ; la taxe n'est jamais remisée (elle s'ajoute au net).

CREATE TABLE IF NOT EXISTS taxe_sejour (
    id             INTEGER PRIMARY KEY CHECK (id = 1),
    montant_nuit   INTEGER NOT NULL CHECK (montant_nuit >= 0), -- par adulte et par nuit
    max_nuits      INTEGER NOT NULL CHECK (max_nuits > 0)      -- nombre de nuits comptées
);

INSERT OR IGNORE INTO taxe_sejour (id, montant_nuit, max_nuits) VALUES (1, 2000, 7);
