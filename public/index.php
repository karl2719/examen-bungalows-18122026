<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = Bungalows\ControleDemande::erreursDemande($saisie, $jour, $db);

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => $erreurs],
        ]);
        return;
    }

    $erreurs = Bungalows\Tarif::erreursSejourMinimal($saisie['arrivee'], $saisie['depart']);

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => $erreurs],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.'],
    ]);
});

Flight::route('POST /annuler/@id', function (int $id): void {
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
    $stmt->execute([$id]);
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.'],
        ]);
        return;
    }

    if ($reservation['statut'] === 'ANNULEE') {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Réservation déjà annulée.'],
        ]);
        return;
    }

    if ($jour >= (string) $reservation['depart']) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => "Annulation impossible : le séjour est terminé."],
        ]);
        return;
    }

    $calcul = Bungalows\Annulation::calculer(
        (int) $reservation['net'],
        (int) $reservation['verse'],
        (string) $reservation['arrivee'],
        $jour
    );

    $maj = $db->prepare(
        "UPDATE reservation
         SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
         WHERE id = ?"
    );
    $maj->execute([
        $calcul['penalite'],
        $calcul['remboursement'],
        $jour,
        $id,
    ]);

    page([
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation n°' . $id . ' annulée. Pénalité : ' . $calcul['penalite']
                . ' Ar, remboursement : ' . $calcul['remboursement']
                . ' Ar, reste dû : ' . $calcul['reste_du'] . ' Ar.',
        ],
    ]);
});

Flight::start();
