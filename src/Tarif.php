<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarif
{
    /**
     * Remise de longue durée (R8) sur le sous-total des nuits.
     * Les paliers (min_nuits => pourcentage) sont lus en base (table remise_longue_duree).
     *
     * @return array{pourcentage:int,montant:int}
     */
    public static function remiseLongueDuree(PDO $db, int $sousTotal, int $nbNuits): array
    {
        $pourcentage = self::pourcentageLongueDuree($db, $nbNuits);
        $montant = self::arrondir($sousTotal * $pourcentage, 100);

        return [
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }

    /**
     * Retourne le pourcentage de remise applicable pour un nombre de nuits donné,
     * en prenant le palier le plus élevé atteint (lu depuis la base).
     */
    public static function pourcentageLongueDuree(PDO $db, int $nbNuits): int
    {
        $stmt = $db->prepare(
            'SELECT pourcentage FROM remise_longue_duree WHERE min_nuits <= :nb_nuits ORDER BY min_nuits DESC LIMIT 1'
        );
        $stmt->execute(['nb_nuits' => $nbNuits]);
        $valeur = $stmt->fetchColumn();

        if ($valeur === false) {
            return 0;
        }

        return (int) $valeur;
    }

    /**
     * Remise de fidélité (R9).
     * Les paliers (min_sejours, pourcentage, bloque_si_haute_saison) sont lus en base
     * (table remise_fidelite). On prend le palier le plus élevé atteint.
     * - Non applicable si le palier bloque en haute saison et qu'une nuit est en haute saison.
     * - Un séjour terminé = réservation CONFIRMEE dont le départ est <= jour.
     * - Le client est identifié par son courriel (majuscules/espaces ignorés).
     *
     * @param list<string> $nuits
     * @return array{pourcentage:int,montant:int,applicable:bool,nb_sejours:int}
     */
    public static function remiseFidelite(PDO $db, int $sousTotal, string $email, string $jour, array $nuits): array
    {
        $nbSejours = self::nbSejoursTermines($db, $email, $jour);

        // Palier le plus élevé atteint (lu depuis la base)
        $stmt = $db->prepare(
            'SELECT pourcentage, bloque_si_haute_saison
             FROM remise_fidelite
             WHERE min_sejours <= :nb
             ORDER BY min_sejours DESC
             LIMIT 1'
        );
        $stmt->execute(['nb' => $nbSejours]);
        $ligne = $stmt->fetch();

        if ($ligne === false) {
            return ['pourcentage' => 0, 'montant' => 0, 'applicable' => false, 'nb_sejours' => $nbSejours];
        }

        $pourcentage = (int) $ligne['pourcentage'];
        $bloqueSiHauteSaison = ((int) $ligne['bloque_si_haute_saison']) === 1;

        // pas de remise fidélité si une nuit est en haute saison
        $applicable = $pourcentage > 0;
        if ($bloqueSiHauteSaison && self::contientHauteSaison($nuits)) {
            $applicable = false;
        }

        if (!$applicable) {
            return [
                'pourcentage' => $pourcentage,
                'montant' => 0,
                'applicable' => false,
                'nb_sejours' => $nbSejours,
            ];
        }

        return [
            'pourcentage' => $pourcentage,
            'montant' => self::arrondir($sousTotal * $pourcentage, 100),
            'applicable' => true,
            'nb_sejours' => $nbSejours,
        ];
    }

    /**
     * Nombre de séjours terminés du client (CONFIRMEE, depart <= jour).
     * Courriel normalisé (minuscules, espaces autour ignorés).
     */
    public static function nbSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $email = strtolower(trim($email));

        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND LOWER(TRIM(email)) = :email"
        );
        $stmt->execute(['jour' => $jour, 'email' => $email]);

        return (int) $stmt->fetchColumn();
    }

    /** True si la nuit (AAAA-MM-JJ) est en haute saison (R5). */
    public static function estHauteSaison(string $nuit): bool
    {
        $md = substr($nuit, 5, 5); // MM-DD

        // Haute saison : 15 juillet au 15 septembre, et 15 décembre au 5 janvier (bornes incluses)
        if ($md >= '07-15' && $md <= '09-15') {
            return true;
        }
        if ($md >= '12-15' || $md <= '01-05') {
            return true;
        }

        return false;
    }

    /**
     * True si au moins une nuit du séjour est en haute saison.
     *
     * @param list<string> $nuits
     */
    public static function contientHauteSaison(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if (self::estHauteSaison($nuit)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Taxe de séjour (R11).
     * Paramètres lus en base (table taxe_sejour) : montant par adulte et par nuit,
     * nombre maximum de nuits comptées. Les enfants sont exonérés.
     * La taxe n'est jamais remisée : elle s'ajoute au net (total = net + taxe).
     */
    public static function taxeSejour(PDO $db, int $adulte, int $nbNuits): int
    {
        $ligne = $db->query('SELECT montant_nuit, max_nuits FROM taxe_sejour WHERE id = 1')->fetch();

        if ($ligne === false) {
            return 0;
        }

        $nc = min($nbNuits, (int) $ligne['max_nuits']);

        return $adulte * $nc * (int) $ligne['montant_nuit'];
    }

    /**
     * Choisit la remise à appliquer (R10).
     * Les remises ne se cumulent pas : on garde la plus forte (plus grand pourcentage).
     * En cas d'égalité de pourcentage, la remise de longue durée est retenue.
     *
     * @param array{pourcentage:int,montant:int} $duree
     * @param array{pourcentage:int,montant:int,applicable:bool,nb_sejours:int} $fidelite
     * @return array{type:string,pourcentage:int,montant:int}
     */
    public static function choisirRemise(array $duree, array $fidelite): array
    {
        $montantDuree = (int) $duree['montant'];
        $pctDuree = (int) $duree['pourcentage'];

        $montantFidelite = (!empty($fidelite['applicable'])) ? (int) $fidelite['montant'] : 0;
        $pctFidelite = (!empty($fidelite['applicable'])) ? (int) $fidelite['pourcentage'] : 0;

        // Fidélité retenue seulement si son pourcentage est STRICTEMENT plus grand.
        // En cas d'égalité -> longue durée (R10).
        if ($pctFidelite > $pctDuree) {
            return ['type' => 'fidélité', 'pourcentage' => $pctFidelite, 'montant' => $montantFidelite];
        }

        if ($montantDuree > 0) {
            return ['type' => 'longue durée', 'pourcentage' => $pctDuree, 'montant' => $montantDuree];
        }

        // Pas de remise de durée ; fidélité éventuelle (cas non atteint en pratique car égalité gérée plus haut)
        if ($montantFidelite > 0) {
            return ['type' => 'fidélité', 'pourcentage' => $pctFidelite, 'montant' => $montantFidelite];
        }

        return ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0];
    }

    /**
     * Arrondi à l'entier le plus proche (0,5 vers le haut), en arithmétique entière.
     * Calcule round(valeur / diviseur).
     */
    public static function arrondir(int $valeur, int $diviseur): int
    {
        if ($diviseur <= 0) {
            throw new \InvalidArgumentException('Diviseur invalide.');
        }
        if ($valeur >= 0) {
            return intdiv($valeur + intdiv($diviseur, 2), $diviseur);
        }
        return -intdiv((- $valeur) + intdiv($diviseur, 2), $diviseur); }

    private static ?array $reglesSaison = null;

    public static function coefficientSaison(string $nuit): int
    {
        $md = substr($nuit, 5, 5); 
        $regles = self::reglesSaison();

        foreach (['haute', 'moyenne'] as $nom) {
            foreach ($regles['periodes'][$nom] as $periode) {
                if (self::dansPeriode($md, $periode['debut'], $periode['fin'])) {
                    return $regles['coefficients'][$nom];
                }
            }
        }

        return $regles['coefficients']['basse'];
    }

    public static function estHauteSaison(string $nuit): bool
    {
        return self::coefficientSaison($nuit) === self::reglesSaison()['coefficients']['haute'];
    }

    public static function estWeekend(string $nuit): bool
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return false;
        }
        $jour = (int) $date->format('N'); 
        return $jour === 5 || $jour === 6;
    }

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = self::coefficientSaison($nuit);
        $weekEnd = self::estWeekend($nuit) ? 120 : 100;

        return intdiv($prixBase * $saison * $weekEnd + 5000, 10000);
    }
    public static function minimumNuits(array $nuits): int
    {
        $hauteSaison = false;

        foreach ($nuits as $nuit) {
            $md = substr((string) $nuit, 5, 5);
            if ($md >= '12-24' || $md <= '01-01') {
                return 5;
            }
            if (self::estHauteSaison((string) $nuit)) {
                $hauteSaison = true;
            }
        }

        if ($hauteSaison) {
            return 3;
        }

        return 1;
    }

    public static function erreursSejourMinimal(string $arrivee, string $depart): array
    {
        $nuits = Dates::nuits($arrivee, $depart);
        $nbNuits = count($nuits);
        $minimum = self::minimumNuits($nuits);

        if ($nbNuits < $minimum) {
            return [
                'Séjour trop court : ' . $minimum . ' nuit(s) minimum pour cette période (' . $nbNuits . ' nuit(s) demandée(s)).',
            ];
        }

        return [];
    }

    private static function reglesSaison(): array
    {
        if (self::$reglesSaison === null) {
            $regles = require __DIR__ . '/saisons.php';
            self::$reglesSaison = $regles;
        }
        return self::$reglesSaison;
    }

    private static function dansPeriode(string $md, string $debut, string $fin): bool
    {
        if ($debut <= $fin) {
            return $md >= $debut && $md <= $fin;
        }
        return $md >= $debut || $md <= $fin;
    }
}
