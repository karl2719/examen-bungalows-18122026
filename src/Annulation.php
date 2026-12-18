<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $pourcentage = self::pourcentage($joursAvant);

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

    public static function pourcentage(int $joursAvant ): int
    {
        if ($joursAvant < 0) {
            return 100; 
        }

        $seuilSansPenalite = 14;
        $seuil30 = 7;
        $seuil70 = 2;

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
