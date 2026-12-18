# Notes du binôme

Binôme : Maminaina ANDRINANASOLO et Rinah Karl RAVOHITSOA 
Groupe / classe : Groupe A P18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Maminiaina | Rinah Karl |
| 2 | Maminiaina | Rinah Karl |
| 3 | Maminiaina | Rinah Karl |

## Architecture choisie

Les classes ajoutées pour les règles métier sont ControleDemande, Tarif et Annulation. Base et Dates étaient fournies dans le projet de départ (Dates a été corrigée pour valider correctement les dates). Je liste les classes utilisées et leur rôle pour rendre l'architecture complète.

| Classe | Rôle |
|---|---|
| ControleDemande | Validation de la demande (R1 dates, R3 capacité, R4 adulte/durée max) avec cumul des refus selon §2.4. |
| Tarif | Règles tarifaires : coefficient saison (R5), week-end/prix d'une nuit (R6), séjour minimal (R7) ; lit les données de saisons.php. |
| Annulation | Calcul d'annulation (R13/R14) : pourcentage selon jours avant arrivée (seuils doublés si arrivée en haute saison), pénalité/remboursement/reste dû. |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date inexistante au format valide (2027-02-30) | Refusé par Dates::lire() (round-trip Y-m-d) ; si date invalide, seul ce refus s'affiche | Test devis Vanille 30/02→04/03/2027 (jour 2026-12-18) → refus date invalide |
| 2 | R1/R4 | Départ = arrivée (0 nuit) | Refusé (départ doit être strictement après l’arrivée) ; la durée n’est pas traitée comme un cas valide | Test Vanille 10→10/02/2027 → refus départ non après l’arrivée |
| 3 | R3 | Enfants avec arrondi supérieur (1 enfant = 1 place, 5 enfants = 3 places) | Calcul entier intdiv(enfants + 1, 2) (sans float) ajouté aux adultes | Ylang 2 adultes+1 enfant → refus (3>2) ; Vanille 2+4 → accepté (4≤4) ; Vanille 2+5 → refus (5>4) |
| 4 | R5/R7 | Période à cheval sur l’année (Noël/Nouvel An, haute saison fin décembre/début janvier) | Saisons gérées par plages MM-DD (dont 12-15→01-05) ; R7 détecte 24/12→01/01 sur MM-DD | 2028-01-05 → haute, 2028-01-06 → basse ; séjour 30/12/2027→02/01/2028 → min 5 nuits |
| 5 | R13/R14 | Arrivée dépassée / annulation le jour du départ | Arrivée dépassée → pénalité 100 % ; annulation refusée si dateAnnulation >= départ (séjour terminé) | Calcul J-(-1) → 100 % ; annulation id existant avec date = départ → refus « séjour terminé » |
| 6 | R4/R3 | Refus cumulables (adulte manquant et capacité dépassée) | Tous les refus R4/R3 (et R1 ordre/passé) sont collectés dans la même liste ; seule la date invalide est isolée | 0 adulte + 5 enfants sur Ylang (cap. 2) → 2 refus affichés ensemble |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison (nuit d'arrivée en haute saison) |
|---|---|---|
| 14 ou plus / 28 ou plus | 0 % | 0 % |
| 7 à 13 / 14 à 27 | 30 % | 30 % |
| 2 à 6 / 4 à 13 | 70 % | 70 % |
| 0 ou 1 / 0 à 3, ou arrivée dépassée | 100 % | 100 % |

Règle : pénalité sur le *net, arrondie à l’ariary le plus proche (0,5 vers le haut). remboursement = max(0, versé − pénalité). reste dû = max(0, pénalité − versé). Seuils doublés si la nuit d’arrivée est en haute saison (R14).*

## Réponses aux questions

Deux séjours se chevauchent si début1 < fin2 && début2 < fin1 (périodes [arrivée, départ), le départ est exclu). Cela couvre les 4 cas : un départ le jour de l’arrivée de l’autre donne fin1 == début2 donc pas de chevauchement.
Un bungalow se libère le matin du départ ; le nouveau client peut arriver le même jour l’après-midi. Exemple : un client quitte le bungalow le 14 janvier au matin, un autre peut réserver à partir du 14 janvier (arrivée le 14) sans conflit.
« Non cumulable » (R10) : la remise de fidélité existe mais on ne l’additionne pas à la remise de longue durée — on garde la plus forte (cas C : 8 % fidélité vs 10 % longue durée → on retient 10 %). « Non applicable » (R9) : la remise de fidélité n’existe pas du tout quand une nuit est en haute saison (cas E : haute saison → pas de remise fidélité à comparer).
La taxe est de 2 000 Ar par adulte et par nuit, comptée seulement sur les 7 premières nuits (R11). Pour F : 2 adultes × 2 000 Ar × 7 nuits = 28 000 Ar, même si le séjour dure 14 nuits.
R14 dépend de la nuit d’arrivée : le 15/07 est en haute saison (bornes incluses), donc les seuils sont doublés (13 jours avant < 14 → 70 %) ; le 14/07 est en saison moyenne, donc seuils normaux (13 jours avant ≥ 7 → 30 %). La haute saison ne s’applique qu’à la nuit d’arrivée, pas au reste du séjour.
Un DELETE perd les informations de gestion : on perdrait l’historique de la réservation (montants net/taxe/versé, dates, client) et on perdrait la trace de l’annulation (pénalité, remboursement, date d’annulation). Cela fausserait aussi la fidélité (R9) et l’audit. D’où la suppression logique (statut = ANNULEE).
Séquence (sans verrou) : (1) client A vérifie la dispo → aucune réservation en conflit ; (2) client B vérifie la dispo → aucune réservation en conflit (A n’a pas encore inséré) ; (3) A insère ; (4) B insère → double réservation. Avec BEGIN IMMEDIATE, la transaction prend un verrou d’écriture dès le début : B ne peut pas démarrer sa vérification/insertion tant que la transaction de A n’est pas commit/rollback, donc B relit l’état après A et voit le conflit.


## Bogue le plus instructif

Symptôme : tous les devis étaient refusés avec « date invalide », même pour des dates correctes (ex. 2027-02-10).
Cause : Dates::lire() comparait la date avec $d->format('AAAA-MM-JJ') (chaîne invalide comme format PHP) au lieu de 'Y-m-d', donc la comparaison échouait toujours.
Correction : remplacer format('AAAA-MM-JJ') par format('Y-m-d') pour faire le round-trip de validation prévu ; vérifié avec les cas R1 du TP.