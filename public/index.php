<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Disponibilite;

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

Flight::route('POST /devis', function (): void {
    $demande = demande();
    $db = Base::ouvrir();
    $erreurs = [];
    $lignes = [];

    $arrivee = Dates::lire($demande['arrivee']);
    $depart = Dates::lire($demande['depart']);

    if ($arrivee === null || $depart === null) {
        $erreurs[] = 'les dates saisies ne sont pas valide ';
    } elseif ($depart <= $arrivee) {
        $erreurs[] = 'le depart doit etre apres l’arrive';
    } elseif (Disponibilite::estDisponible(
        $db,
        $demande['id_bungalow'],
        $demande['arrivee'],
        $demande['depart']
    )) {
        $lignes[] = ['disponibilite', 'Le bungalow est disponible'];
    } else {
        $erreurs[] = 'le bungalow est deja reserve ou ferme sur ces date';
    }

    page([
        'saisie' => $demande,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => [],
            'reservable' => false,
        ],
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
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

    // R7 : séjour minimal (contrôlé seulement si la demande est valide)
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

Flight::start();
