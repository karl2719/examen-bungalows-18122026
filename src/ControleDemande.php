<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class ControleDemande
{
    /**
     * Contrôle la demande (R1, R3, R4).
     *
     * @param array{id_bungalow?:int|string,arrivee?:string,depart?:string,adultes?:int|string,enfants?:int|string} $d
     * @return list<string>
     */
    public static function erreursDemande(array $d, string $jour, PDO $db): array
    {
        $arrivee = (string) ($d['arrivee'] ?? '');
        $depart = (string) ($d['depart'] ?? '');
        $adultes = (int) ($d['adultes'] ?? 0);
        $enfants = (int) ($d['enfants'] ?? 0);
        $idBungalow = (int) ($d['id_bungalow'] ?? 0);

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

        $nbNuits = count(Dates::nuits($arrivee, $depart));
        if ($adultes < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }
        if ($nbNuits > 30) {
            $erreurs[] = "Un séjour dure 30 nuits au plus.";
        }

        $stmt = $db->prepare('SELECT id, nom, capacite FROM bungalow WHERE id = ?');
        $stmt->execute([$idBungalow]);
        $bungalow = $stmt->fetch();

        if ($bungalow === false) {
            $erreurs[] = "Bungalow inexistant.";
        } else {
            $placesEnfants = intdiv($enfants + 1, 2);
            $places = $adultes + $placesEnfants;
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = "Capacité dépassée : " . $places . " place(s) demandée(s) pour " . (int) $bungalow['capacite'] . " disponible(s).";
            }
        }

        return $erreurs;
    }
}
