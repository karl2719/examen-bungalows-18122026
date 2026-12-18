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
        return -intdiv((- $valeur) + intdiv($diviseur, 2), $diviseur);
    }
}
