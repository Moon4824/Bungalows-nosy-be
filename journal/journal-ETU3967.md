# Journal de bord individuel

**Nom et prénom :** RAZAFIMANANTSOA Rojovola Salomon
**Numéro étudiant :** ETU003967
**Binôme avec :** RAKOTONDRAMANANA Andriantsoa Iantran'ny Avo (ETU003970)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure             | Niveau | Tâche réalisée           | Hash du commit | Jeu d'essai vérifié | Remarque                                |
| --- | ------------------------- | ------ | --------------------------- | -------------- | --------------------- | --------------------------------------- |
| 1   | 18/12 12h12 | 1 | Validation des dates (R1) et route `POST /devis` | `128a4a2` | 4 cas curl : 2027-02-30 refusé ; 10→12 déc. 2026 passé ; 10→10 fév. refusé ; 18→20 déc. 2026, jour=18 accepté | `<` et non `<=` ; date invalide = seul refus (retour immédiat) |
| 2   | 18/12 12h41 | 1 | Contrôle de capacité et bungalow inexistant (R3) | `a584d3c` | Ylang 2 adultes/1 enfant refus ; Vanille 2/4 accepté ; Vanille 2/5 refus ; `id=99` refus ; 2027-02-30 toujours seul refus | Signature étendue avec `PDO $db` ; `intdiv($enfants+1, 2)` pour l'arrondi supérieur ; requête avec paramètre lié |
| 3   | 18/12 13h07 | 1 | Contrôles de durée et d'adulte (R4) | `dd2b391` | 31 nuits refusé ; 30 nuits accepté ; 0 adulte refusé ; cumul durée + adulte + capacité ; régression 2027-02-30 | `> 30` et non `>= 30` ; `ecartJours()` appelé après R1 ; refus du même groupe accumulés |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------- | -------------------- |
| 1      | `3cce0e9` | R2 correct : condition `arrivee < depart` / `debut < :depart` en `<` strict, requête liée sur `CONFIRMEE` + fermetures, paramètre `ignoreId` prévu. Disponibilité bien appelée après la validation R1. | Aucune (câblage fait en `d6aa328`) |
| 2      |           |                           |                      |
| 3      |           |                           |                      |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
| ------ | -------------- | ---- |
| 1      | `niveau-1`   |      |
| 2      | `niveau-2`   |      |
| 3      | `niveau-3`   |      |
