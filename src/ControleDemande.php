<?php
declare(strict_types=1);

namespace Bungalows;

final class ControleDemande
{
    public static function erreursR1(array $d, string $jour): array
    {
        $arrivee = (string) ($d['arrivee'] ?? '');
        $depart = (string) ($d['depart'] ?? '');

        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if ($dateArrivee === null || $dateDepart === null) {
            return ["La date d'arrivée ou de départ est invalide (format attendu : AAAA-MM-JJ)."];
        }

        $erreurs = [];

        if ($arrivee < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }

        if ($depart <= $arrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }

        return $erreurs;
    }
}
