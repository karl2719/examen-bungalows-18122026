<?php

declare(strict_types=1);

namespace Bungalows;

final class Acompte
{
    public static function calculer(int $net, string $arive, string $jour): int
    {
        $joursAvantArrivee = Dates::ecartJours($jour, $arive);

        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $acompte = intdiv($net * 30 + 99999, 100000) * 1000;

        if ($acompte > $net) {
            $acompte = $net;
        }

        return $acompte;
    }
}
