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
