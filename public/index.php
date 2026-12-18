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
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = Bungalows\ControleDemande::erreursDemande($saisie, $jour, $db);

    // Disponibilité (R2) : contrôlée seulement si la demande de base est valide.
    if ($erreurs === [] && !Disponibilite::estDisponible(
        $db,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart']
    )) {
        $erreurs[] = 'Le bungalow est déjà réservé ou fermé sur ces dates.';
    }

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
        ]);
        return;
    }

    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
    $stmt->execute([$saisie['id_bungalow']]);
    $bungalow = $stmt->fetch();

    $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
    $nbNuits = count($nuits);
    $prixBase = (int) $bungalow['prix_base'];

    $detail = [];
    $sousTotal = 0;
    foreach ($nuits as $nuit) {
        $prixNuit = $prixBase; // base (saisons/week-end à ajouter au niveau 2)
        $detail[] = [$nuit, $prixNuit];
        $sousTotal += $prixNuit;
    }

    $remiseDuree = Bungalows\Tarif::remiseLongueDuree($db, $sousTotal, $nbNuits);
    $remiseFidelite = Bungalows\Tarif::remiseFidelite($db, $sousTotal, $saisie['email'], $jour, $nuits);

    $remiseAppliquee = ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0];
    if ($remiseDuree['montant'] > 0 || ($remiseFidelite['applicable'] && $remiseFidelite['montant'] > 0)) {
        // En cas d'égalité de pourcentage, la remise de longue durée est retenue (R10).
        if ($remiseFidelite['applicable'] && $remiseFidelite['pourcentage'] > $remiseDuree['pourcentage']) {
            $remiseAppliquee = ['type' => 'fidélité', 'pourcentage' => $remiseFidelite['pourcentage'], 'montant' => $remiseFidelite['montant']];
        } elseif ($remiseDuree['montant'] > 0) {
            $remiseAppliquee = ['type' => 'longue durée', 'pourcentage' => $remiseDuree['pourcentage'], 'montant' => $remiseDuree['montant']];
        } else {
            $remiseAppliquee = ['type' => 'fidélité', 'pourcentage' => $remiseFidelite['pourcentage'], 'montant' => $remiseFidelite['montant']];
        }
    }

    $net = $sousTotal - $remiseAppliquee['montant'];

    $lignes = [
        ['Nombre de nuits', (string) $nbNuits],
        ['Sous-total', $sousTotal],
    ];
    if ($remiseAppliquee['montant'] > 0) {
        $lignes[] = ['Remise ' . $remiseAppliquee['type'] . ' (' . $remiseAppliquee['pourcentage'] . ' %)', -$remiseAppliquee['montant']];
    } else {
        $lignes[] = ['Remise', 0];
    }
    $lignes[] = ['Net', $net];

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => false,
        ],
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
