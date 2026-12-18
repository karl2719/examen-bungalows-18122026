# Journal de bord individuel

**Nom et prénom :** ANDRIANASOLO Maminiaina
**Numéro étudiant :** ETU4133
**Binôme avec :** RAVOHITSOA Rinah Karl (ETU4061)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h00| 1 | Valitation des dates de reservation(R1) | `ba91f8`  | Vanille 30/02→04/03/2027 : refus (date invalide) ; Vanille 10→10/02/2027 : refus (départ non après arrivée) ; Ylang 10→12/12/2026 (jour simulé 2026-12-18) : refus (arrivée dans le passé) | |
| 2 | 18/12 12h50 | 1 | Contrôle de Capacité(R3) | `18754d`| Ylang 10→13/02/2027, 2 adultes + 1 enfant : refus (capacité 3 > 2) ; Vanille 10→13/02/2027, 2 adultes + 4 enfants : accepté (4 ≤ 4) ; Vanille 10→13/02/2027, 2 adultes + 5 enfants : refus (capacité 5 > 4) | Correction de la fonction lire dans Dates |
| 3 | 18/12 13h05| 1 | Durée maximale et adulte minimum(R4) | `34900c5`| Vanille 10→13/02/2027, 0 adulte + 1 enfant : refus (au moins un adulte) ; Vanille 10/02→13/03/2027, 2 adultes : refus (plus de 30 nuits) | |
| 4 | 18/12 13h49 | 2 | Saison(R5) | `4ced056` | Vanille 180 000 Ar/nuit : jeudi 2027-02-04 → 180 000 Ar ; vendredi 2027-07-16 → 324 000 Ar | Les saisons sont dans `saisons.php` pour ne pas à avoir à modifier le seed et le schema|
| 5 | 18/12 14h00 | 2 | Séjour minimal(R7) | `e236bf1` | Vanille : 24→27/12/2027 refus (5 nuits minimum) ; 14→16/07/2027 refus (3 nuits minimum, nuit du 15 en haute saison) ; 20→23/12/2027 accepté | |
| 6 | 18/12 14h13 | 2 | Week-end (R6) | `b5c00e` | Vanille 180 000 Ar/nuit : jeudi 2027-02-04 → 180 000 Ar ; vendredi 2027-02-05 → 216 000 Ar ; vendredi 2027-07-16 → 324 000 Ar | |
| 7 | 18/12 15h02 | 3 | Pénalité d'annulation(R13) | `652e67f` | Rakoto (Ylang 10→14/01/2027, net 456 000, versé 137 000) : annulation 27/12/2026 (14 j) → pénalité 0, remb. 137 000, reste 0 ; 03/01/2027 (7 j) → 30 % (136 800), remb. 200, reste 0 ; 05/01/2027 (5 j) → 70 % (319 200), remb. 0, reste 182 200 | |
| 8 | 18/12 15h05 | 3 | Hausse saison(R14) | `49395e2` | Vanille 10→15/08/2027 (net 1 458 000, versé 438 000, arrivée haute saison) : annulation 13/07/2027 (28 j) → 0 %, remb. 438 000 ; 28/07/2027 (13 j) → 70 % (1 020 600), reste 582 600 ; 06/08/2027 (4 j) → 70 % (1 020 600), reste 582 600 ; 07/08/2027 (3 j) → 100 % (1 458 000), reste 1 020 000 | | 

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
