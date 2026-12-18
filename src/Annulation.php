<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /**
     * Calcule la pénalité d'annulation (R13, R14).
     *
     * @return array{jours_avant:int,pourcentage:int,penalite:int,remboursement:int,reste_du:int}
     */
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $arriveeHauteSaison = Tarif::estHauteSaison($arrivee); 
        $pourcentage = self::pourcentage($joursAvant, $arriveeHauteSaison);

        $penalite = intdiv($net * $pourcentage + 50, 100); 
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        return [
            'jours_avant' => $joursAvant,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }

    public static function pourcentage(int $joursAvant, bool $arriveeHauteSaison): int
    {
        if ($joursAvant < 0) {
            return 100; 
        }

        $seuilSansPenalite = $arriveeHauteSaison ? 28 : 14;
        $seuil30 = $arriveeHauteSaison ? 14 : 7;
        $seuil70 = $arriveeHauteSaison ? 4 : 2;

        if ($joursAvant >= $seuilSansPenalite) {
            return 0;
        }
        if ($joursAvant >= $seuil30) {
            return 30;
        }
        if ($joursAvant >= $seuil70) {
            return 70;
        }

        return 100; 
    }
}
