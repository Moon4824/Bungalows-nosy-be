# Notes du binôme

**Binôme :** RAZAFIMANANTSOA Rojovola Salomon (A) et RAKOTONDRAMANANA Andriantsoa Iantran'ny Avo (B)
**Groupe / classe :** P18 B , S5

## Répartition du travail

| Niveau | Personne A | Personne B |
| --- | --- | --- |
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe) :

| Classe                | Rôle                                                                                                                                                                                                            |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Base.php`          | Connexion SQLite (fourni)                                                                                                                                                                                        |
| `Dates.php`         | Outils de dates : lire, écart en jours, ajouter, liste des nuits (fourni)                                                                                                                                       |
| `Demande.php`       | Validation de la demande (R1, R3, R4) : dates valides, arrivée non passée, départ strictement après l'arrivée, durée ≤ 30 nuits, au moins un adulte, capacité et bungalow existant                       |
| `Disponibilite.php` | Contrôle de disponibilité (R2) : une requête SQL compte les lignes en conflit (réservations `CONFIRMEE` et périodes de fermeture), avec un paramètre `ignoreId` pour ignorer une réservation précise |
| `Tarif.php`         | Saisons (R5), week-end et prix d'une nuit (R6) : `saison()`, `estWeekEnd()`, `prixNuit()`                                                                                                                  |
| `Sejour.php`        | Séjour minimal (R7) : `minimumNuits()` selon haute saison / période de Noël                                                                                                                                 |
| `Remise.php`        | Remises (R8–R10) : `dureePourcentage()`, `fidelitePourcentage()`, `pourcentage()`, `type()`, `montant()`, `compterTermines()`                                                                       |
| `Taxe.php`          | Taxe de séjour (R11) : 2 000 Ar/adulte/nuit, plafonnée à 7 nuits                                                                                                                                              |
| `Acompte.php`       | Acompte (R12) : 30 % du net arrondi au millier supérieur, net entier si arrivée < 7 jours                                                                                                                      |
| `Devis.php`         | Orchestration du devis : validation, R7+R2, calcul lignes/détail, `reservable`                                                                                                                                |
| `Reservation.php`   | Réservation sûre (R15) : `BEGIN IMMEDIATE`, vérif dispo + INSERT dans la même transaction                                                                                                                  |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
| --- | --- | --- | --- | --- |
| 1 | R1 : date invalide (ex. 2027-02-30) | Le refus doit être le seul | Refus : date invalide (saisie impossible dans le champ date, test avec `curl`) | Jeu d'essai « Vanille 30 février 2027 → 4 mars 2027 » |
| 2 | R1 : départ = arrivée | Refus : départ pas après l'arrivée | `depart <= arrivee` → refus | Jeu d'essai « Vanille 10 → 10 février 2027 » |
| 3 | R2 : départ jour J = arrivée jour J | Pas de chevauchement : Ylang 16→18 janv. 2027 est libre (Rasoa part le 16) | Bornes semi-ouvertes `[arrivée, depart)` | Jeu d'essai « Ylang 16 → 18 janvier 2027 : accepté » |
| 4 | R2 : bornes d'une période de fermeture `[debut, fin)` | Vanille 27 fév.→1er mars accepté ; 2→4 mars refusé (fermeture 1er→8 mars) | Fermeture prise en compte comme des réservations | Jeu d'essai Vanille (fermeture du 1er au 8 mars 2027) |
| 5 | R3 : capacité | Ylang 2 adultes + 1 enfant = 3 places pour 2 | Refus : capacité (2 + 1 = 3 places pour 2) | Jeu d'essai « Ylang 10→13 février 2027, 2/1 » |
| 6 | R2 : chevauchement d'une nuit | Ylang 13→15 janv. 2027 chevauche le séjour Rakoto (10→14) | Refus : occupé (une nuit en commun) | Jeu d'essai « Ylang 13 → 15 janvier 2027 : refus » |

## Table de décision de l'annulation

| Jours avant l'arrivée                  | Hors haute saison | Haute saison |
| --------------------------------------- | ----------------- | ------------ |
| 14 ou plus (28 ou plus)                 | 0 %               | 0 %          |
| 7 à 13 (14 à 27)                      | 30 %              | 30 %         |
| 2 à 6 (4 à 13)                        | 70 %              | 70 %         |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 %             | 100 %        |

Les seuils entre parenthèses s'appliquent quand la **nuit d'arrivée** est de haute saison (R14) ; le pourcentage, lui, ne change pas d'une colonne à l'autre.

## Réponses aux questions

1. Deux segments se chevauchent ssi le début du premier est **strictement avant** la fin du deuxième **et** le début du deuxième est **strictement avant** la fin du premier : `arrivee < :depart AND depart > :arrivee`. Avec `<=` à la place de `<`, un départ le jour J et une arrivée le jour J seraient comptés comme conflictuels (piège de l'annexe).

   | Période 1     | Période 2     | Chevauchement ?                        |
   | -------------- | -------------- | -------------------------------------- |
   | 10 → 14 janv. | 14 → 16 janv. | non (départ jour J = arrivée jour J) |
   | 10 → 14 janv. | 13 → 15 janv. | oui (nuit du 13)                       |
   | 10 → 20 janv. | 12 → 13 janv. | oui (période contenue)                |
   | 10 → 12 janv. | 10 → 12 janv. | oui (identiques)                       |
2. Le client qui part libère le bungalow le matin ; le suivant arrive l'après-midi, il n'y a pas de nuit commune. Exemple de la vie réelle : un locataire rend les clés à 10 h, le suivant prend possession à 15 h le même jour.
3. « Non cumulable » (R10) signifie que les deux remises existent (longue durée et fidélité) mais on n'en garde que la plus forte : dans l'exemple C (7 nuits et 5 séjours terminés), la remise de longueur vaut 10 % et celle de fidélité 8 % → on garde 10 %. « Non applicable » (R9) signifie que la fidélité ne s'applique tout simplement pas : dans l'exemple E (séjour en haute saison), aucune remise de fidélité n'est calculée, même si le client a 5 séjours terminés.
4. La taxe est de 28 000 Ar pour 14 nuits car elle est plafonnée à 7 nuits : `2000 * adultes * min(nbNuits, 7)` = `2000 * 2 * min(14, 7)` = 28 000 Ar (et non 14 nuits × 2 adultes × 2 000 = 56 000 Ar).
5. Les **seuils** de jours sont doublés quand la **nuit d'arrivée** est en haute saison (R14), pas les pourcentages. Le 14 juillet 2027 est en saison moyenne : 13 jours avant l'arrivée tombe dans la tranche 7–13 → **30 %**. Le 15 juillet 2027 est en haute saison (seule la nuit d'arrivée compte) : les seuils doublés donnent la tranche 4–13 pour 13 jours → **70 %**.
6. Un `DELETE` supprimerait l'historique de la réservation. Deux informations perdues : (1) **la pénalité et le remboursement** calculés à l'annulation (preuve financière de ce qui a été retenu/remboursé) ; (2) **la date d'annulation** (preuve que l'annulation a eu lieu, ainsi que le lien avec la somme versée). La suppression logique (`statut = 'ANNULEE'`, champs conservés) libère le bungalow tout en gardant ces informations.
7. Sans verrou, deux clients peuvent se croiser entre la vérification de disponibilité et l'insertion :

   | Temps | Client A | Client B |
   | --- | --- | --- |
   | t1 | vérifie le créneau → libre | |
   | t2 | | vérifie le créneau → libre (A n'a pas encore inséré) |
   | t3 | insère la réservation | |
   | t4 | | insère la réservation → **double réservation** |

   Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture dès le début de la transaction (avant la vérification). B ne peut pas obtenir son propre `BEGIN IMMEDIATE` tant que A n'a pas fait `COMMIT` ou `ROLLBACK` (SQLite renvoie `database is locked`). Quand B peut enfin continuer, il relit la disponibilité et voit la réservation de A : il refuse. (Voir la sortie de `concurrence.php`.)

**Question bonus (Bonus B).** Le déclencheur rend-il `BEGIN IMMEDIATE` inutile ?

Non, pas complètement : les deux se complètent.

- Le **trigger** est un filet de sécurité en base (défense en profondeur) : il empêche toute insertion `CONFIRMEE` qui chevauche une autre, même via un `INSERT` manuel ou un autre programme. Sans lui, une erreur applicative pourrait violer l'invariant.
- Mais il ne remplace pas `BEGIN IMMEDIATE` côté application : sans verrou, deux transactions concurrentes peuvent passer la vérification de disponibilité puis tenter l'insertion en même temps ; le trigger fera échouer l'une avec `CHEVAUCHEMENT`, mais l'application devra gérer cette erreur (rollback, message). `BEGIN IMMEDIATE` sérialise proprement la séquence « vérifier puis insérer », évite la course et donne un comportement prévisible.
- Conclusion : le trigger protège l'invariant des données ; `BEGIN IMMEDIATE` protège le déroulement métier. Il faut garder les deux.

## Bogue le plus instructif

- **Symptôme :** deux séjours qui se touchaient (départ le 16 janvier, arrivée le 16 janvier) étaient refusés à tort comme « occupés ».
- **Cause :** la condition de chevauchement utilisait `<=` sur les bornes au lieu de `<`.
- **Correction :** utiliser `arrivee < :depart AND depart > :arrivee` (intervalles semi-ouverts `[arrivée, départ[`), puis vérifier avec le tableau des quatre cas et l'essai « Ylang 16 → 18 janvier 2027 : accepté ».

### Niveau 3 — concurrence (R15)

- **Symptôme :** deux clients réservent le même bungalow sur le même créneau en même temps.
- **Cause :** sans verrou, A vérifie libre → B vérifie libre → A insère → B insère (les deux voient le créneau libre).
- **Correction :** `BEGIN IMMEDIATE` avant la vérification + insertion, `COMMIT`/`ROLLBACK` dans tous les cas.

Sortie de `php concurrence.php` :

```
--- (a) SANS verrou (interleaving) ---
A voit libre ? oui
B voit libre ? oui
A insère la réservation (id=11)
B insère la réservation (id=12)
Réservations CONFIRMEE sur ce créneau : 2  <-- DOUBLE RÉSERVATION (bug)

--- (b) AVEC verrou BEGIN IMMEDIATE ---
A : BEGIN IMMEDIATE (verrou d'écriture pris)
A voit libre ? oui
A insère (pas encore commit)
B : BEGIN IMMEDIATE refusé -> SQLSTATE[HY000]: General error: 5 database is locked
A : COMMIT
B (après commit de A) voit libre ? non
B : ROLLBACK (refusé, bungalow déjà pris)
Réservations CONFIRMEE sur ce créneau : 1  <-- UNE SEULE réservation (protégé)
```
