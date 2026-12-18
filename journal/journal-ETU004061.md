# Journal de bord individuel

**Nom et prénom :** RAVOHITSOA Rinah Karl
**Numéro étudiant :** ETU4061
**Binôme avec :** ANDRIANASOLO Maminiaina (ETU4133)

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
| 1 | 18/12 13h36 | 1 | Disponibilite / chevauchement (R2) | `4abe1ce` | Ylang 14-> 16 janv. : occupe ; 16-> 18 janv. : accepte | Relecture de la condition `arrivee < depart && depart > arrivee` |
| 2 | 18/12 14h00 | 2 | Remise de longue duree (R8) avec paliers en base | `d1489f3` | 7 nuits ->  10 % ; 14 nuits ->  15 % ; 5 nuits ->  0 % | Migration `001_remise_longue_duree.sql`, valeurs lues en base |
| 3 | 18/12 14h10 | 2 | Correction de l'initialisation de la base (fichier SQLite vide/partiel) | `8fbc97b` | GET / après suppression du fichier ->  HTTP 200 | `Base::ouvrir()` verifie la table `bungalow` avant de charger schema/seed |
| 4 | 18/12 14h37 | 2 | Remise de fidelite (R9) avec paliers/conditions en base | `ec7ad4d` |- | Migration `002_remise_fidelite.sql`, courriel normalise `LOWER(TRIM())` |
| 5 | 18/12 14h51 | 2 | Non-cumul des remises, plus forte retenue (R10) | `4ca36d4` | duree 10 % vs fidelite 8 % -> duree ; egalite 10/10 ->  duree | `Tarif::choisirRemise()` + arrondi entier 0,5 vers le haut |
| 6 | 18/12 15h07 | 2 | Taxe de sejour (R11) avec paramètres en base | `9bfbed9` |- | Migration `003_taxe_sejour.sql`, taxe ajoutee après remise (jamais remise) |

## Relectures croisees

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | Niveau-1 |`2c0fb1a`|
| 2 | `niveau-2` | Niveau2 |`cf7b43b`|
| 3 | `niveau-3` | Niveau-3 | `e3b2b59`|
