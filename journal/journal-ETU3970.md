# Journal de bord individuel

**Nom et prénom :** RAKOTONDRAMANANA Andriantsoa Iantran'ny Avo
**Numéro étudiant :** ETU003970
**Binôme avec :** RAZAFIMANANTSOA Rojovola Salomon (ETU003967)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/3cce0e9-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure    | Niveau | Tâche réalisée                                       | Hash du commit | Jeu d'essai vérifié                                                                                                    | Remarque                                                                                                         |
| --- | ---------------- | ------ | ------------------------------------------------------- | -------------- | ------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------- |
| 0   | 18/12 12h28      | 1      | Contrôle de disponibilité (R2)                        | `3cce0e9`    | Ylang 14→16 janv. 2027 → **occupé** (Rasoa)                                                                     | Requête SQL unique avec paramètres liés ; paramètre ignoreId prévu                                          |
| 1   | 18/12<br />13h24 | 1      | Câblage de la route /devis avec la disponibilité (R2) | `d6aa328`    | Ylang 14→16 janv. 2027 → **indisponible** ; Ylang 16→18 janv. 2027 → acceptable                                | Route /devis appelle désormais Disponibilite::estLibre() après le contrôle Demande                            |
| 2   | 18/12<br />14h22 | 2      | Calcul de la taxe (R11)                                 | `5cf3893`    | Cas F (14 nuits) → 28 000 Ar ; cas A (3 nuits, 2 adultes) → 12 000 Ar                                                  | Taxe plafonnée à 7 nuits ; enfants exonérés                                                                  |
| 3   | 18/12<br />14h50 | 2      | Calcul des remises (R8–R10)                            | `ca4cf99`    | n=7 → 10 % ; n=14 → 15 % ; n=5, 2 terminés → 5 % ; n=5, 5 terminés → 8 % ; haute saison → 0 %                     | R8 (10 %/15 %) ; R9 (5 %/8 %, non applicable si haute saison) ; R10 : max des deux                               |
| 4   | 18/12<br />14h57 | 2      | Calcul de l'acompte (R12)                               | `faafa97`    | A : 184 000 ; B : 360 000 ; G (arrivée < 7 j) : net entier 2 340 000 ; H : 519 000                                      | 30 % du net, arrondi au millier supérieur, plafonné au net ; net entier si arrivée < 7 jours                  |
| 5   | 18/12<br />15h09 | 2      | Assemblage du devis et câblage POST /devis (R7–R12)   | `2de1ac2`    | Cas A/C/D/E/G via Devis::calculer() + smoke test HTTP (devis affiché, bouton Réserver)                                 | R7+R2 affichés ensemble ; détail nuit par nuit ; lignes (nuits, sous-total, remise, net, taxe, total, acompte) |
| 6   | 18/12<br />15h47 | 3      | Réservation sûre (R15)                                | `ad2cb91`    | 1ère réservation insérée (id=1, CONFIRMEE, net/taxe/verse/cree_le OK) ; 2e tentative même créneau → refus         | BEGIN IMMEDIATE + vérif dispo dans la transaction + COMMIT/ROLLBACK ; route /reserver recalcule le devis        |
| 7   | 18/12<br />15h49 | 3      | Preuve de concurrence (R15, concurrence.php)            | `2f03c21`    | Sans verrou : 2 insertions passent ; avec BEGIN IMMEDIATE : B bloqué (database is locked) puis refus après COMMIT de A | Script 2 connexions PDO, base réinitialisée entre démos ; sortie notée dans NOTES.md                         |
| 8   | 18/12<br />16h35 | Bonus  | Bonus B — déclencheur anti-chevauchement (SQL)        | `6679400`        | 1er INSERT direct OK ; 2e INSERT direct refusé (`CHEVAUCHEMENT`) sur base neuve                                       | Trigger BEFORE INSERT sur reservation CONFIRMEE (RAISE ABORT) ; question bonus répondue dans NOTES.md           |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu   | Remarque faite à l'autre                                                                                                                                                                                                                                         | Suite donnée (hash) |
| ------ | ----------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------- |
| 1      | `dd2b391` | Demande::valid couvre R1, R3 (capacité via intdiv((enfants + 1) / 2)) et R4 (durée ≤ 30 nuits, adulte ≥ 1)                                                                                                                                                    |                      |
| 2      | `67e849f` | R5/R6/R7 (Tarif + Sejour) : saison par `MM-JJ` (bornes incluses), week-end ven./sam. seulement, prix `intdiv(base*saison*weekEnd+5000,10000)` ; R7 renvoie 5 (Noël) / 3 (haute saison) / 1. Vérifié par calcul (cas A–H, min 24→27 déc. = 5).           |                      |
| 3      | `c6349f0` | Annulation (R13/R14) : refus (inconnue/déjà annulée/séjour terminé), paliers doublés si nuit d'arrivée en haute saison (Tarif::saison), pénalité arrondie `intdiv(net*pct+50,100)`, remboursement/reste dû calculés, UPDATE logique (pas de DELETE). |                      |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash        |
| ------ | -------------- | ----------- |
| 1      | `niveau-1`   | `a4a133b` |
| 2      | `niveau-2`   | `086f2a1` |
| 3      | `niveau-3`   | `46871d5` |
