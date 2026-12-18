<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Reservation
{
    public static function enregistrer(PDO $db, array $d, string $jour, int $net, int $taxe, int $verse): array
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            if (!Disponibilite::estDisponible($db, (int) $d['id_bungalow'], $d['arrivee'], $d['depart'])) {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'erreur' => 'Bungalow déjà réservé ou fermé sur ces dates.'];
            }

            $stmt = $db->prepare('INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, "CONFIRMEE", :net, :taxe, :verse, :cree_le)');
            $stmt->execute([
                'id_bungalow' => (int) $d['id_bungalow'],
                'nom_client' => trim((string) $d['nom_client']),
                'email' => trim((string) $d['email']),
                'arrivee' => (string) $d['arrivee'],
                'depart' => (string) $d['depart'],
                'adultes' => (int) $d['adultes'],
                'enfants' => (int) $d['enfants'],
                'net' => $net,
                'taxe' => $taxe,
                'verse' => $verse,
                'cree_le' => $jour,
            ]);

            $db->exec('COMMIT');
            return ['ok' => true];
        } catch (\Throwable $e) {
            try {
                $db->exec('ROLLBACK');
            } catch (\Throwable $ignored) {
            }
            throw $e;
        }
    }
}
