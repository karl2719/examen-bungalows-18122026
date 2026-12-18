<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationAIgnorer = null
    ): bool {
        $conditionIgnorer = $idReservationAIgnorer === null
            ? ''
            : 'AND id <> :id_a_ignorer';

        $sql = <<<SQL
            SELECT COUNT(*)
            FROM (
                SELECT id
                FROM reservation
                WHERE id_bungalow = :id_reservation
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_reservation
                  AND depart > :arrivee_reservation
                  $conditionIgnorer

                UNION ALL

                SELECT id
                FROM fermeture
                WHERE id_bungalow = :id_fermeture
                  AND debut < :depart_fermeture
                  AND fin > :arrivee_fermeture
            ) AS conflits
            SQL;

        $stmt = $db->prepare($sql);
        $parametres = [
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ];

        if ($idReservationAIgnorer !== null) {
            $parametres['id_a_ignorer'] = $idReservationAIgnorer;
        }

        $stmt->execute($parametres);

        return (int) $stmt->fetchColumn() === 0;
    }
}