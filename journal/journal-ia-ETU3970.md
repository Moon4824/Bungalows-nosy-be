# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTONDRAMANANA Andriantsoa Iantran'ny Avo
**Numéro étudiant :** ETU003970
**Binôme avec :** RAZAFIMANANTSOA Rojovola Salomon (ETU003967)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle         | Demande (résumé en une phrase)                    | Réponse : gardée, modifiée ou rejetée | Vos modifications                                                                | Vérification faite (jeu d'essai, relecture)                                            | Hash du commit |
| --- | ----- | ------------------------ | --------------------------------------------------- | ----------------------------------------- | -------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------- | -------------- |
| 0   | 11h47 | OpenCode , Flint1.1 Free | Requête SQL pour compter les conflits              | Gardée                                   |                                                                                  | 12→16 janv. → **occupé** (2 conflits)                                          | `3cce0e9`    |
| 1   | 13h24 | OpenCode , Flint1.1 Free | Intégrer la disponibilité dans la route /devis    | Gardée                                   | La route appelle `Disponibilite::estLibre()` après le contrôle `Demande`   | Ylang 14→16 janv. 2027 → refus ; Ylang 16→18 janv. 2027 → acceptable                | `d6aa328`    |
| 2   | 14h22 | OpenCode , Flint1.1 Free | Calcul de la taxe (R11)                             | Modifiee                                  | Mettre les valeurs dans des constante                                           | Cas F (14 nuits) → 28 000 Ar ; Cas A (3 nuits, 2 adultes) → 12 000 Ar                 | `5cf3893`    |
| 3   | 15h08 | OpenCode , Flint1.1 Free | Assemblage du devis et route POST /devis (niveau 2) | Gardée                                   | Remise::montant/type/compterTermines ajoutés                                    | Cas A/C/D/E/G OK via Devis::calculer() ; smoke test HTTP /devis (200, bouton Réserver) | `2de1ac2`        |
| 4   | 15h42 | OpenCode , Flint1.1 Free | Réservation sûre R15 (transaction)                | Modifiée                                 | Fonction enregistrer                                                             | 1ère insert OK (id=1), 2e refusée ; net/taxe/verse/cree_le/statut enregistrés        | `ad2cb91`        |
| 5   | 15h50 | OpenCode , Flint1.1 Free | Script concurrence.php (preuve R15)                 | Gardée                                   | 2 connexions PDO, interleaving sans verrou puis BEGIN IMMEDIATE + busy_timeout=0 | Double réservation sans verrou ; refus avec verrou ; sortie notée dans NOTES.md       |    `2f03c21`            |

> Bilan personnel (trois à cinq lignes)

1. L'IA a proposé `<=` pour la condition de chevauchement, ce qui aurait fait refuser le cas « départ jour J / arrivée jour J » ; repéré avec le tableau à la main du md (question 1).
2. J'ai compris pourquoi la comparaison de texte fonctionne pour les dates au format `AAAA-MM-JJ`.
3. R2 : une période se chevauche ssi elle partage au moins une nuit ; les réservations non `CONFIRMEE` (annulées) ne bloquent pas le bungalow.

## Déclaration

- [X] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [X] Je peux expliquer l'ensemble du code livré.
