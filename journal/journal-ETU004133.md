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
| 4 | 18/12 13h49 | 2 | Saison(R5) | `4ced056` | | Les saisons sont dans `saisons.php` pour ne pas à avoir à modifier le seed et le schema|
| 5 | 18/12 14h00 | 2 | Séjour minimal(R7) | `e236bf1` | | |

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
