<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite fournie aux étudiants. */
final class Base
{
    private const RACINE = __DIR__ . '/..';

    /** Base de l'application (fichier data/bungalows.sqlite), créée avec les données de démonstration au premier appel. */
    public static function ouvrir(): PDO
    {
        $chemin = self::RACINE . '/data/bungalows.sqlite';
        $existe = file_exists($chemin);
        $db = self::connexion('sqlite:' . $chemin);

        // Base neuve OU fichier vide/partiel (ex. créé mais jamais initialisé) : on initialise.
        $initialisee = (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='bungalow'")->fetchColumn() > 0;
        if (!$existe || !$initialisee) {
            $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
            $db->exec(file_get_contents(self::RACINE . '/seed.sql'));
        }

        self::migrer($db);
        return $db;
    }

    /** Base vide en mémoire, avec le schéma seulement : sert aux tests. */
    public static function enMemoire(): PDO
    {
        $db = self::connexion('sqlite::memory:');
        $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
        self::migrer($db);
        return $db;
    }

    private static function connexion(string $dsn): PDO
    {
        $db = new PDO($dsn);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        return $db;
    }

    /**
     * Applique les migrations SQL (dossier migrations/) pas encore jouées.
     * Permet de faire évoluer une base existante sans la supprimer.
     */
    private static function migrer(PDO $db): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS migration (nom TEXT PRIMARY KEY, appliquee_le TEXT NOT NULL)');
        $deja = $db->query('SELECT nom FROM migration')->fetchAll(PDO::FETCH_COLUMN);
        $deja = array_flip($deja);

        $fichiers = glob(self::RACINE . '/migrations/*.sql');
        if ($fichiers === false) {
            return;
        }
        sort($fichiers);

        foreach ($fichiers as $fichier) {
            $nom = basename($fichier);
            if (isset($deja[$nom])) {
                continue;
            }
            $db->exec((string) file_get_contents($fichier));
            $stmt = $db->prepare("INSERT INTO migration (nom, appliquee_le) VALUES (?, datetime('now'))");
            $stmt->execute([$nom]);
        }
    }
}
