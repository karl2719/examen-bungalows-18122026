# Journal d'usage de l'IA individuel

**Nom et prénom :** RAVOHITSOA Rinah Karl
**Numéro étudiant :** ETU4061
**Binôme avec :** ANDRIANASOLO Maminiaina (ETU4133)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 |11h40|Github Copilot | Comment faire un Count | demande |-|-|-|`0c9e6d`|
| 2 |12h30|ChatGpt|Corriger la requete sql dans Disponinilite |modifie| ajout de la section Union All |-|`0c9e6d`|
| 3 | 13h51 |OpenCode bigPickel| Generer un fichier de migration | genere | Creer une fichier de migration qui inlcus la creation de la table remise_longue_duree |relecture du code |`d1489f3`|
| 4 | 13h55 | Opencode BigPickle | Commenter les derniere modife | genere | - | - | `d1489f3` |
| 5 | 14h05 | OpenCode BigPickle | Corriger l initialisation de la base quand le fichier SQLite existe mais est vide | garde | ajout d un test sur la présence de la table `bungalow` avant exécution du schema/seed | lancement `php -S` + GET / (HTTP 200) | `8fbc97b` |
| 6 | 14h20 | Opencode BigPickel | Generer un fichier de migration pour la creation d une table | garder | creer un fichier .sql pour la migration et aajout des donnees de remise | compilation du code et relecture |`ec7ad4d`|
| 7 | 14h34 | Codex GPT 5.6 | Commenter les derniere modifications | garder | commentaire sur les fonctions et l implementation | - | `ec7ad4d` |
| 8 | 14h34 | OpenCode BigPickel | Ordonner a effectuer des test , si tout ce passe bien ne pas toucher au code meme si elle propose des modification | rejeter | effectuer des test | - | - |
## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : 
en testant , en relisant le code 
2. Une chose comprise grâce à elle : 
Usage de "UNION ALL" dans une requete sql 
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R2

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
