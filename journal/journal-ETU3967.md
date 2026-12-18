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
| 4   | 18/12 14h21 | 2 | Calcul de la saison d'une nuit (R5) | `13751f0` | 04/02/2027 basse 100 %, 16/07/2027 haute 150 %, 05/05/2027 moyenne 120 % | Comparaison sur `MM-JJ` ; haute saison de fin d'année en deux morceaux (`>= 12-15` ou `<= 01-05`) |
| 5   | 18/12 14h22 | 2 | Prix d'une nuit et majoration week-end (R6) | `7b4ae18` | Vanille 180000 : jeu. 04/02/2027 = 180000 ; ven. 05/02/2027 = 216000 ; ven. 16/07/2027 = 324000 | Formule entière `intdiv(base*saison*weekEnd+5000,10000)` ; vendredi/samedi seulement |
| 6   | 18/12 14h23 | 2 | Séjour minimal selon les nuits (R7) | `67e849f` | 24→27/12/2027 min 5 ; 14→16/07/2027 min 3 ; 20→23/12/2027 min 3 (accepté) | R7 testé sur toutes les nuits ; Noël prioritaire, sinon haute saison, sinon 1 |
| 7   | 18/12 16h10 | 3 | Annulation : pénalité, remboursement, reste dû (R13) | `1ecf286` | Rakoto id=3 (net 456000, versé 137000) : 27/12/2026 → 0/137000/0 ; 03/01/2027 → 136800/200/0 ; 05/01/2027 → 319200/0/182200 | Base recréée entre chaque essai ; route `/annuler/@id` typée `int|string` (Flight passe une chaîne) ; annulation logique (pas de DELETE) |
| 8   | 18/12 16h12 | 3 | Annulation en haute saison : seuils doublés (R14) | `c6349f0` | Arrivée 10/08/2027 (haute saison) : 13/07 (28 j) 0 % ; 28/07 (13 j) 70 % ; 06/08 (4 j) 70 % ; 07/08 (3 j) 100 % | Seuils doublés selon la nuit d'arrivée (`Tarif::saison(arrivee)==150`) ; pourcentages identiques ; variables nommées pour faciliter modification |
| 9   | 18/12 16h46 | Bonus A | Recherche de la prochaine arrivée libre | `977cb33` | Ylang 2 nuits dès 2027-01-10 → 2027-01-16 ; Vanille 5 nuits dès 2027-03-01 (fermeture) → 2027-03-08 | Scan jour par jour sur 365 jours, réutilise `Disponibilite::estLibre()` ; bouton ajouté sur la page |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------- | -------------------- |
| 1      | `3cce0e9` | R2 correct : condition `arrivee < depart` / `debut < :depart` en `<` strict, requête liée sur `CONFIRMEE` + fermetures, paramètre `ignoreId` prévu. Disponibilité bien appelée après la validation R1. | Aucune (câblage fait en `d6aa328`) |
| 2      | `2de1ac2` | R8-R12 bien séparés (Remise/Taxe/Acompte/Devis) : SQL fidélité avec `lower(trim(email))` et `depart <= :jour`, tie R10 en faveur de la durée, taxe plafonnée à 7 nuits, acompte arrondi au millier supérieur et net entier si < 7 jours. | Aucune |
| 3      |           |                           |                      |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
| ------ | -------------- | ---- |
| 1      | `niveau-1`   |      |
| 2      | `niveau-2`   |      |
| 3      | `niveau-3`   |      |
