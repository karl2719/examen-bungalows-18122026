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

    $erreurs = Bungalows\Tarif::erreursSejourMinimal($saisie['arrivee'], $saisie['depart']);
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

    // Remises (R8 durée, R9 fidélité) : on applique la plus forte (R10).
    $remiseDuree = Bungalows\Tarif::remiseLongueDuree($db, $sousTotal, $nbNuits);
    $remiseFidelite = Bungalows\Tarif::remiseFidelite($db, $sousTotal, $saisie['email'], $jour, $nuits);
    $remiseAppliquee = Bungalows\Tarif::choisirRemise($remiseDuree, $remiseFidelite);

    $net = $sousTotal - $remiseAppliquee['montant'];

    // Taxe de séjour (R11) : par adulte, sur les premières nuits seulement.
    $taxe = Bungalows\Tarif::taxeSejour($db, $saisie['adultes'], $nbNuits);
    $total = $net + $taxe;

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
    $lignes[] = ['Taxe de séjour (sur place)', $taxe];
    $lignes[] = ['Total', $total];
    // R7 : séjour minimal (contrôlé seulement si la demande est valide)
    $erreursMin = Bungalows\Tarif::erreursSejourMinimal($saisie['arrivee'], $saisie['depart']);
    if ($erreursMin !== []) {
        $erreurs = array_merge($erreurs, $erreursMin);
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
        ]);
        return;
    }

    $acompte = Bungalows\Acompte::calculer($net, $saisie['arrivee'], $jour);
    $lignes[] = ['Acompte à verser', $acompte];

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => true,
            'net' => $net,
            'taxe' => $taxe,
            'acompte' => $acompte,
        ],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = Bungalows\ControleDemande::erreursDemande($saisie, $jour, $db);
    if ($erreurs === []) {
        $erreurs = array_merge($erreurs, Bungalows\Tarif::erreursSejourMinimal($saisie['arrivee'], $saisie['depart']));
    }
    if ($erreurs !== []) {
        page(['saisie' => $saisie, 'jour' => $jour, 'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false]]);
        return;
    }

    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
    $stmt->execute([$saisie['id_bungalow']]);
    $bungalow = $stmt->fetch();

    $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
    $nbNuits = count($nuits);
    $prixBase = (int) $bungalow['prix_base'];
    $sousTotal = 0;
    foreach ($nuits as $nuit) {
        $sousTotal += $prixBase;
    }

    $remiseDuree = Bungalows\Tarif::remiseLongueDuree($db, $sousTotal, $nbNuits);
    $remiseFidelite = Bungalows\Tarif::remiseFidelite($db, $sousTotal, $saisie['email'], $jour, $nuits);
    $remiseAppliquee = Bungalows\Tarif::choisirRemise($remiseDuree, $remiseFidelite);
    $net = $sousTotal - $remiseAppliquee['montant'];
    $taxe = Bungalows\Tarif::taxeSejour($db, $saisie['adultes'], $nbNuits);
    $acompte = Bungalows\Acompte::calculer($net, $saisie['arrivee'], $jour);

    // R15 : vérification disponibilité + enregistrement dans la même transaction.
    $res = Bungalows\Reservation::enregistrer($db, $saisie, $jour, $net, $taxe, $acompte);
    if (!$res['ok']) {
        page(['saisie' => $saisie, 'jour' => $jour, 'resultat' => ['erreurs' => [$res['erreur']], 'lignes' => [], 'detail' => [], 'reservable' => false]]);
        return;
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => 'Réservation enregistrée. Acompte versé : ' . number_format($acompte, 0, ',', ' ') . ' Ar.'],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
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
