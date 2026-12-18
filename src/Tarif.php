<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarif
{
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
