# Journal d'usage de l'IA individuel

**Nom et prénom :** RAZAFIMANANTSOA Rojovola Salomon
**Numéro étudiant :** ETU003967
**Binôme avec :** RAKOTONDRAMANANA Andriantsoa Iantran'ny Avo (ETU003970)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure               | Outil et modèle       | Demande (résumé en une phrase)             | Réponse : gardée, modifiée ou rejetée | Vos modifications                                       | Vérification faite (jeu d'essai, relecture) | Hash du commit |
| --- | ------------------- | ---------------------- | -------------------------------------------- | ----------------------------------------- | ------------------------------------------------------- | -------------------------------------------- | -------------- |
| 1   | 12h12 | OpenCode — Hy4 flash Free | Cadrage de la question R1 : structure du TP FlightPHP, format des dates et frontières des refus | Gardée, puis recopiée et comprise à la main | J'ai tapé `src/Demande.php` et la route moi-même ; j'ai changé le `grep` pour vérifier chaque refus attendu | 4 cas curl : date invalide seule, arrivée passée, départ = arrivée, arrivée le jour même acceptée | `128a4a2` |
| 2   | 12h41 | OpenCode — Hy4 flash Free | Cadrage de la question R3 : arrondi supérieur des enfants, bungalow inexistant et paramètre lié | Gardée, puis recopiée à la main | J'ai ajouté `use PDO;`, le paramètre `$db` et la requête liée moi-même ; j'ai gardé le même motif de `grep` | 5 essais curl : Ylang 2/1 refus, Vanille 2/4 accepté, Vanille 2/5 refus, `id=99` refus, régression date invalide | `a584d3c` |
| 3   | 13h07 | OpenCode — Hy4 flash Free | Cadrage de la question R4 : borne des 30 nuits, au moins un adulte et ordre des refus cumulés | Gardée, puis reprise à la main | J'ai placé les deux contrôles après R1, avant la requête de capacité ; vérifié le cas pile 30 nuits et le cumul des trois refus | 5 essais curl : 31 nuits refus, 30 nuits accepté, 0 adulte refus, cumul des trois refus, régression date invalide | `dd2b391` |
| 4   | 14h21 | OpenCode — Hy4 flash Free | Cadrage de la question R5 : bornes de saison en `MM-JJ` et cas de la haute saison à cheval sur l'année | Gardée, puis recopiée à la main | J'ai écrit `Tarif::saison()` avec des variables locales et les bornes de l'énoncé ; vérifié les cas limites de saison | Vérification sur 04/02 (basse), 16/07 (haute), 05/05 (moyenne) | `13751f0` |
| 5   | 14h22 | OpenCode — Hy4 flash Free | Cadrage de la question R6 : arrondi entier du prix nuit et majoration week-end multiplicative | Gardée, puis recopiée à la main | J'ai ajouté les constantes de week-end/majoration et la formule `intdiv` ; vérifié les 3 prix du sujet | Vanille : 04/02 = 180000, 05/02 = 216000, 16/07 = 324000 | `7b4ae18` |
| 6   | 14h23 | OpenCode — Hy4 flash Free | Cadrage de la question R7 : priorité Noël/haute saison et interprétation du cas 20→23 décembre | Gardée, corrigée après vérification | J'ai écrit `Sejour::minimumNuits()` avec variables locales ; corrigé l'attente du test 20→23 déc. (haute saison => min 3) | 24→27/12 min 5 ; 14→16/07 min 3 ; 20→23/12 min 3 | `67e849f` |
| 7   | 16h10 | OpenCode — Hy4 flash Free | Cadrage de la question R13 : calcul des jours avant arrivée, paliers de pénalité et valeurs remboursement/reste dû | Gardée, puis reprise à la main | J'ai implémenté `Annulation::appliquer()` et la route `/annuler/@id` ; corrigé le type du paramètre route (`int|string`) après erreur 500 ; recréé la base entre les essais | Rakoto id=3 : 27/12/2026 0/137000/0 ; 03/01/2027 136800/200/0 ; 05/01/2027 319200/0/182200 | `1ecf286` |
| 8   | 16h12 | OpenCode — Hy4 flash Free | Cadrage de la question R14 : doublement des seuils quand la nuit d'arrivée est en haute saison | Gardée, puis reprise à la main | J'ai séparé les seuils/pourcentages en variables et ajouté le branchement haute saison sur `Tarif::saison(arrivee)` | Cas haute saison 10/08/2027 : 28 j 0 %, 13 j 70 %, 4 j 70 %, 3 j 100 % | `c6349f0` |
| 9   | 16h46 | OpenCode — Hy4 flash Free | Cadrage de la question Bonus A : recherche de la première arrivée libre sur un horizon d'un an | Gardée, puis reprise à la main | J'ai ajouté la route/formulaire et gardé la logique dans `Disponibilite::prochaineArriveeLibre()` (réutilise `estLibre`) | Ylang 2 nuits dès 2027-01-10 → 2027-01-16 ; Vanille 5 nuits dès 2027-03-01 → 2027-03-08 | `977cb33` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
