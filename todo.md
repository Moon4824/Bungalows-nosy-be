# Todo — Bungalows de Nosy Be (niveaux 1 à 3)

> Plan de travail détaillé, à cocher au fur et à mesure. Périmètre : **niveaux 1, 2 et 3** (les bonus A et B sont exclus). Ce document est un guide : le code livré doit rester explicable par les deux membres du binôme.

## 0. Repères avant de commencer

### État du dépôt (constaté)

- [X] Projet de départ en place : `GET /` seulement dans `public/index.php`.
- [X] Classes fournies : `src/Base.php` (base fichier + `enMemoire()` pour les tests), `src/Dates.php` (`lire`, `ecartJours`, `ajouter`, `nuits`).
- [X] `schema.sql`, `seed.sql` et `app/views/accueil.php` sont complets : la vue affiche déjà `resultat.erreurs`, `resultat.lignes`, `resultat.detail`, le bouton `reserver` (si `resultat.reservable`) et `message`.
- [X] `NOTES.md` et les 4 journaux individuels sont initialisés (`journal/journal-ETU3967.md`, `journal/journal-ETU3970.md`, `journal/journal-ia-ETU3967.md`, et un 4e fichier mal nommé, voir §5.2).
- [ ] À créer : les routes `POST /devis`, `POST /reserver`, `POST /annuler/@id` et les classes métier dans `src/`.

### Conventions à respecter partout (pièges de l'annexe)

- **Dates** : chaînes `AAAA-MM-JJ` strictes. Comparer en texte fonctionne (`2027-02-05 > 2027-02-04`), mais `2027-2-5` est invalide. `Dates::lire()` refuse `2027-02-30`.
- **Une nuit = la date du soir**. Séjour 10 → 12 = nuits des 10 et 11 ; le **jour de départ n'est pas une nuit**.
- **Montants entiers en ariary**, jamais de `float`. Arrondi « 0,5 vers le haut » avec des entiers : `intdiv($valeur * $pourcentage + $diviseur / 2, $diviseur)` (ex. `intdiv($x * $pct + 50, 100)`).
- **La date du jour est toujours un paramètre** (`jourDuFormulaire()`), jamais un `date()` caché dans une règle : sinon les jeux d'essai sont impossibles à rejouer.
- **Groupes de refus** : une date invalide → *seul* ce refus ; durée / adulte / capacité s'affichent ensemble ; séjour minimal (R7) et indisponibilité (R2) s'affichent ensemble mais seulement si la demande est valide.

### Répartition (hypothèse à confirmer avant de coder)

| Niveau | Personne A — ETU003967 (Salomon)           | Personne B — ETU003970 (Iantran'ny Avo) |
| ------ | ------------------------------------------- | ---------------------------------------- |
| 1      | Validation de la demande (R1, R3, R4)       | Disponibilité (R2)                      |
| 2      | Saisons, week-end, séjour minimal (R5–R7) | Remises, taxe, acompte (R8–R12)         |
| 3      | Annulation (R13, R14)                       | Réservation sûre (R9, R15)             |

Règle de fonctionnement : **A code, B relit, puis on passe au niveau suivant**. Un commit par tâche, message court en français, hash (7 caractères) noté dans son propre journal, étiquette `niveau-X` poussée en fin de niveau.

---

## 0bis. Structure FlightPHP retenue et sécurité (comparaison avec `Shein.anay`)

### Réponse à la question « routes dans `public/index.php` = pas sécurisé ? »

**Non.** L'endroit où l'on *déclare* les routes n'a aucun impact sur la sécurité. Dans `Shein.anay` aussi, le **front controller** est `public/index.php` (28 lignes) : il se contente de charger `app/config/bootstrap.php`, qui charge l'autoload, la config, les services, les routes, puis appelle `start()`. La différence est purement **organisationnelle** : les routes y sont dans `app/config/routes.php`, ici elles sont dans `public/index.php`.

Ce qui fait réellement la sécurité, c'est :

1. le **document root** : ici `php -S localhost:8000 -t public` ne sert que `public/` → `src/`, `data/`, `schema.sql`, `composer.json` ne sont pas téléchargeables ;
2. les **requêtes préparées / paramètres liés** pour toute donnée utilisateur ;
3. l'**échappement en sortie** (`htmlspecialchars` déjà présent dans `app/views/accueil.php`) ;
4. la **validation stricte des entrées** (dates, `jour`, entiers, identifiants) ;
5. la **transaction verrouillée** pour la réservation ;
6. la configuration d'erreurs (ne pas afficher les traces en production).

### Ce que fait `Shein.anay` et pourquoi on ne le copie pas

| Élément                     | `Shein.anay`                                           | Ce TP                           | Décision                                                             |
| ----------------------------- | -------------------------------------------------------- | ------------------------------- | --------------------------------------------------------------------- |
| Front controller              | `public/index.php` → `app/config/bootstrap.php`     | `public/index.php` direct     | Garder direct (4 routes seulement)                                    |
| Routes                        | `app/config/routes.php` + `$router->group()`         | dans `index.php`              | Garder dans `index.php` (≈ 15 lignes)                              |
| Contrôleurs / services / ORM | `app/controllers`, `app/config/services.php`, Runway | classes `src/` métier        | Garder `src/` (le sujet l'impose)                                   |
| Middlewares                   | CSRF, rôles, session, en-têtes de sécurité           | aucun                           | **Pas de middlewares** : surcharge inutile ici                  |
| CSRF                          | jeton + `CsrfMiddleware` sur les POST                  | aucun                           | Voir § « CSRF » ci-dessous                                         |
| `.htaccess`                 | réécriture Apache                                      | absent                          | Ne pas l'ajouter : ignoré par `php -S`, docroot déjà `public/` |
| Secrets                       | `config.php` hors Git                                  | aucun secret, données fictives | Rien à protéger de plus                                             |

### Arborescence retenue (simple et sûre)

```
public/index.php          front controller : autoload, vues, en-têtes, 4 routes, start()
app/views/accueil.php     vue unique (échappement HTML déjà en place)
src/Base.php, Dates.php   fournis
src/Requete.php           lecture + validation des champs (demande(), jour())
src/Demande.php, Disponibilite.php, Tarif.php, Sejour.php,
src/Remise.php, Devis.php, Reservation.php, Annulation.php   règles métier
data/bungalows.sqlite     HORS du document root, exclu par .gitignore
schema.sql, seed.sql, NOTES.md, journal/, concurrence.php
```

- [ ] Ne **rien déplacer** sous `public/` : ni `src/`, ni `data/`, ni les `.sql`.
- [ ] Garder `page()` dans `index.php` : c'est un helper d'affichage, pas une règle métier.
- [ ] Déplacer `demande()` et `jourDuFormulaire()` dans `src/Requete.php` (1 petite classe, pas une « couche ») afin que `index.php` ne contienne que le câblage.

### Checklist de sécurité minimal à cocher pendant l'implémentation

- [ ] **Entrées** : `(int)` sur `id_bungalow`, `adultes`, `enfants` ; `trim` sur texte ; rejeter `enfants < 0` ; refuser un `id_bungalow` inexistant.
- [ ] **`jour` validé** avec `Dates::lire()` : sinon `Dates::ecartJours()` reçoit `null` et provoque une erreur fatale. Refuser avec un texte clair, jamais de `date()` caché dans une règle.
- [ ] **SQL** : 100 % de paramètres liés (`prepare`/`execute`), y compris `COUNT(*)` de disponibilité et de fidélité.
- [ ] **Sortie** : garder `$e()` (`htmlspecialchars`) pour toute valeur affichée, y compris les champs réaffichés de `saisie`.
- [ ] **Argent** : `intdiv` uniquement, jamais de `float`.
- [ ] **Méthodes HTTP** : les 3 actions modifiantes restent déclarées en `POST` ; un `GET /reserver` ne doit rien faire.
- [ ] **Erreurs** : en local `E_ALL` est utile ; avant livraison, `ini_set('display_errors', '0')` + log dans `app/log/` (ou équivalent) pour ne pas exposer les chemins du serveur.
- [ ] **En-têtes** : les poser directement dans `index.php`, sans middleware :

```php
Flight::response()->header('X-Content-Type-Options', 'nosniff');
Flight::response()->header('X-Frame-Options', 'SAMEORIGIN');
Flight::response()->header('Referrer-Policy', 'no-referrer-when-downgrade');
```

### CSRF : pourquoi on s'en passe ici

Le CSRF consiste à faire envoyer une requête à la place d'une victime **connectée** (on abuse de sa session). Ici il n'y a **ni connexion, ni session, ni secret** : `/annuler/@id` est public, donc n'importe qui peut l'appeler directement — un jeton CSRF n'ajouterait aucune protection. Il casserait en plus **tous les jeux d'essai `curl` du sujet**, qui envoient les champs sans jeton.

> Si le projet évolue vers des comptes clients, reprendre le motif de `Shein.anay` : `app/security/Csrf.php` (jeton en session, `hash_equals`, rotation) + champ caché `_csrf_token` dans les formulaires + middleware sur les POST.

---

## 1. Architecture cible — à décider ensemble avant le premier commit

- [ ] Créer d'abord la petite classe commune `src/Requete.php` (`demande()` et `jour()` déplacées de `index.php`) : c'est le seul ajout « structure » par rapport au projet de départ, pas une couche de plus.
- [ ] Convenir des noms de méthodes (indispensable au niveau 2 : B a besoin du prix écrit par A). Proposition :

| Classe (dans `src/`, namespace `Bungalows`) | Rôle                                                                                                                                                                        | Auteur |
| ----------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------ |
| `Demande.php`                                 | `valid(PDO $db, array $d, string $jour): array` → liste de textes de refus (R1, R3, R4)                                                                                   | A      |
| `Disponibilite.php`                           | `estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignoreId = null): bool` (R2)                                                                    | B      |
| `Tarif.php`                                   | `saison(string $nuit): int` (100/120/150), `estWeekEnd(string $nuit): bool`, `prixNuit(string $nuit, int $base): int`, `nuits(...)` délégué à `Dates` (R5, R6) | A      |
| `Sejour.php`                                  | `minimumNuits(array $nuits): int` (R7)                                                                                                                                     | A      |
| `Remise.php`                                  | `pourcentage(int $nbNuits, int $nbTermines, bool $hauteSaison): int` (R8–R10)                                                                                             | B      |
| `Devis.php`                                   | Orchestration : `calculer(PDO $db, array $d, string $jour): array` → `['erreurs', 'lignes', 'detail', 'reservable', 'net', 'taxe', 'acompte']`                          | A + B  |
| `Reservation.php`                             | `enregistrer(PDO $db, array $d, string $jour, array $devis): int` (R15)                                                                                                    | B      |
| `Annulation.php`                              | `appliquer(PDO $db, int $id, string $jour): array` (R13, R14)                                                                                                              | A      |

- [ ] Décider qui calcule le nombre de séjours terminés : B, dans `Devis`, avec une requête SQL (`R9`).
- [ ] Convention de retour : **tableau associatif** conforme au commentaire de `page()` (`erreurs`, `lignes`, `detail`, `reservable`) + valeurs numériques (`net`, `taxe`, `acompte`) nécessaires à la réservation.
- [ ] Garder les routes **très courtes** : lecture via `Requete::demande()` / `Requete::jour()`, appel d'une classe, appel de `page()`. Aucune règle métier dans `public/index.php`.
- [ ] Poser les 3 en-têtes de sécurité dans `index.php` (voir §0bis), sans middleware, et ne **pas** créer `app/config/bootstrap.php`, `services.php` ni de contrôleurs : c'est la structure de `Shein.anay`, inutile pour 4 routes.

Exemple de forme de route (à adapter) :

```php
Flight::route('POST /devis', function (): void {
    $d = Requete::demande();
    $jour = Requete::jour();          // date validée avec Dates::lire()
    $db = Base::ouvrir();

    $resultat = (new Devis($db))->calculer($d, $jour); // erreurs OU lignes/detail
    page(['saisie' => $d, 'resultat' => $resultat, 'jour' => $jour]);
});
```

---

## 2. Niveau 1 — Disponibilité et validation

> Objectif de Mme Voahangy : « ne pas louer deux fois » et refuser les demandes absurdes. À ce niveau, `/devis` affiche seulement les refus ou « demande acceptable ».

### 2.1 A — Validation de la demande (R1, R3, R4)

- [ ] Créer `src/Demande.php`. Méthode `valid(PDO $db, array $d, string $jour): array` retournant un tableau de textes (vide si tout est bon).
- [ ] **R1 — dates** : lire les deux dates avec `Dates::lire()` ; si l'une est `null` (ex. `2027-02-30`), **retour immédiat** avec un seul texte « Date invalide ». Ensuite : arrivée ≥ jour (arriver le jour même est permis), départ > arrivée (strictement).
- [ ] **Bungalow existant** : requête `SELECT capacite FROM bungalow WHERE id = :id` avec paramètre lié. Si aucune ligne → refus « Bungalow inexistant ».
- [ ] **R3 — capacité** : places = `adultes + intdiv($enfants + 1, 2)` (2 enfants = 1 place, arrondi à l'entier supérieur = `intdiv($enfants + 1, 2)`). Refus si `places > capacite`.
- [ ] **R4 — durée et adulte** : `Dates::ecartJours($arrivee, $depart) > 30` → refus ; `adultes < 1` → refus.
- [ ] Respecter l'ordre d'affichage : date invalide **seule** ; puis durée, adulte, capacité **ensemble**.

Extrait de logique (squelette à compléter) :

```php
$a = Dates::lire($d['arrivee']);
$dep = Dates::lire($d['depart']);
if ($a === null || $dep === null) {
    return ['Les deux dates doivent être de vraies dates au format AAAA-MM-JJ.'];
}
$erreurs = [];
if ($d['arrivee'] < $jour)       $erreurs[] = 'Arrivée dans le passé.';
if ($d['depart'] <= $d['arrivee']) $erreurs[] = 'Le départ doit être après l\'arrivée.';
if (Dates::ecartJours($d['arrivee'], $d['depart']) > 30) $erreurs[] = 'Séjour de plus de 30 nuits.';
if ($d['adultes'] < 1)           $erreurs[] = 'Au moins un adulte.';
$places = $d['adultes'] + intdiv($d['enfants'] + 1, 2); // ceil(enfants / 2)
if ($places > $capacite)         $erreurs[] = 'Capacité dépassée.';
return $erreurs;
```

**Pourquoi** : `intdiv($enfants + 1, 2)` est un plafond entier sans virgule : 1 enfant occupe 1 place, 2 enfants 1 place, 5 enfants 3 places.

### 2.2 B — Disponibilité (R2)

- [ ] Créer `src/Disponibilite.php` avec `estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignoreId = null): bool`.
- [ ] **Une requête SQL qui compte les conflits**, avec paramètres liés — pas de boucle PHP sur les réservations.
- [ ] Condition de chevauchement (deux comparaisons strictes) : `reservation.arrivee < :depart AND reservation.depart > :arrivee`.
- [ ] Même condition pour `fermeture` (`debut < :depart AND fin > :arrivee`), en ajoutant `statut = 'CONFIRMEE'` pour les réservations seulement.
- [ ] Prévoir le paramètre `$ignoreId` pour ignorer une réservation précise (utile pour modifier un séjour existant) : `AND (:ignoreId IS NULL OR id <> :ignoreId)`, ou construire la clause conditionnellement.

```sql
SELECT COUNT(*) FROM reservation
WHERE id_bungalow = :id AND statut = 'CONFIRMEE'
  AND (:ignoreId IS NULL OR id <> :ignoreId)
  AND arrivee < :depart AND depart > :arrivee;

SELECT COUNT(*) FROM fermeture
WHERE id_bungalow = :id
  AND debut < :depart AND fin > :arrivee;
```

**Explication (Question 1)** — dessiner deux segments sur une droite : les intervalles sont **semi-ouverts** `[arrivée, départ[`. Deux segments se chevauchent ssi le début du premier est **strictement avant** la fin du deuxième **et** le début du deuxième est **strictement avant** la fin du premier. Avec `<=` à la place de `<`, un départ le jour J et une arrivée le jour J seraient comptés comme conflictuels (piège de l'annexe).

Tableau à remplir à la main dans `NOTES.md` :

| Période 1     | Période 2     | Chevauchement ?                         |
| -------------- | -------------- | --------------------------------------- |
| 10 → 14 janv. | 14 → 16 janv. | non (jour de départ = jour d'arrivée) |
| 10 → 14 janv. | 13 → 15 janv. | oui (nuit du 13)                        |
| 10 → 20 janv. | 12 → 13 janv. | oui (le séjour est contenu)            |
| 10 → 12 janv. | 10 → 12 janv. | oui (identiques)                        |

**Question 2** (à répondre dans `NOTES.md`) : pourquoi accepter une arrivée le jour d'un départ ? Piste : le client qui part libère le bungalow le matin ; le suivant arrive l'après-midi, il n'y a pas de nuit commune. Exemple de la vie réelle : un locataire rend les clés à 10 h, le suivant prend possession à 15 h le même jour.

### 2.3 Câblage de la route `POST /devis` (niveau 1)

- [ ] Dans `public/index.php`, appeler `Demande::valid()` ; s'il y a des refus → `page(['saisie' => $d, 'resultat' => ['erreurs' => $erreurs]])`.
- [ ] Sinon appeler `Disponibilite::estLibre()` → soit refus « Bungalow indisponible sur ces dates », soit `message` de confirmation « demande acceptable » avec la `saisie` réaffichée.
- [ ] Vérifier que les champs du formulaire sont bien réaffichés après un refus (`saisie`) et que `jour` est conservé.

### 2.4 Jeux d'essai — niveau 1 (date du jour simulée `2026-12-18`)

- [ ] Ylang 10→13 fév. 2027, 2/1 → refus capacité.
- [ ] Vanille 10→13 fév., 2/4 → accepté ; 2/5 → refus capacité ; 0/1 → refus adulte.
- [ ] Vanille 30 fév. → 4 mars, 2/0 → refus date invalide (tester en `curl`, le champ `<input type=date>` empêche la saisie).
- [ ] Vanille 10→10 fév. → refus départ ; 10 fév.→13 mars → refus > 30 nuits ; Ylang 10→12 déc. 2026 → refus passé.
- [ ] Ylang 14→16 janv. 2027 → refus (Rasoa) ; 13→15 janv. → refus (1 nuit commune) ; 12→16 janv. → refus ; **16→18 janv. → accepté**.
- [ ] Vanille 2→4 mars → refus (fermeture) ; **27 fév.→1er mars → accepté** ; **8→10 mars → accepté**.

Commande utile pour le cas « date impossible » :

```bash
curl -s -X POST http://localhost:8000/devis \
  -d 'id_bungalow=2&nom_client=Test&email=test@exemple.mg&arrivee=2027-02-30&depart=2027-03-04&adultes=2&enfants=0&jour=2026-12-18'
```

### 2.5 Clôture du niveau 1

- [ ] `NOTES.md` : réponse Q1 (condition unique) et Q2 (arrivée le jour d'un départ) rédigées **avec les mots du binôme**.
- [ ] Un commit par tâche (ex. `Ajout du contrôle de capacité`, `Ajout de la disponibilité SQL`) + lignes dans les deux journaux avec les hashes.
- [ ] Relecture croisée : chaque personne lit le code de l'autre et note une remarque dans son journal.
- [ ] `git tag niveau-1` puis `git push --tags`.

---

## 3. Niveau 2 — Tarification

> Ordre de calcul à recopier sur une feuille avant de coder :
> `nuits → prix de chaque nuit → sous-total → remise (la plus forte) → net → taxe → total → acompte`.

### 3.0 Contrat à figer avant de coder (A ↔ B)

- [ ] A fournit `Tarif::prixNuit(string $nuit, int $prixBase): int` et `Tarif::saison(string $nuit): int` ; B consomme `saison()` pour savoir si une nuit est de haute saison (R9).
- [ ] A fournit la liste des nuits (`Dates::nuits($arrivee, $depart)`) ; B la reçoit en paramètre, ne la recalcule pas.
- [ ] B retourne au minimum `pourcentage`, `remise`, `net`, `taxe`, `total`, `acompte` ; A assemble `lignes` et `detail` pour la vue.

### 3.1 A — Saisons, week-end, séjour minimal (R5, R6, R7)

- [ ] **R5 — saison** : comparer la partie `MM-JJ` de la nuit (`substr($nuit, 5)`), bornes inclusives :
  - haute 150 % : `07-15` → `09-15` **ou** `12-15` → `01-05` (chevauche l'année) ;
  - moyenne 120 % : `05-01` → `07-14` **ou** `09-16` → `11-30` ;
  - basse 100 % : `01-06` → `04-30` **ou** `12-01` → `12-14`.

```php
$md = substr($nuit, 5); // '07-15'
if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') return 150;
if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) return 120;
return 100;
```

- [ ] **R6 — week-end** : vendredi et samedi uniquement (`(int) Dates::lire($nuit)->format('N') >= 5` ; le dimanche vaut 7 → **pas** de majoration). La majoration se **multiplie** avec la saison : `prix = intdiv($base * $saison * $weekEnd + 5000, 10000)` avec `$weekEnd = 120` ou `100`.
  - Vérifications : Vanille jeudi 4 fév. → 180 000 ; vendredi 5 fév. → 216 000 ; vendredi 16 juil. → 324 000.
- [ ] **R7 — séjour minimal** : sur **toutes** les nuits, prendre l'exigence la plus forte :
  - 5 nuits si une nuit est entre `12-24` et `01-01` inclus ;
  - sinon 3 nuits si une nuit est de haute saison (150) ;
  - sinon 1 nuit.
  - Refus affiché **en même temps** qu'une éventuelle indisponibilité (R2), mais seulement si la demande de niveau 1 est valide.
  - Essais : 24→27 déc. 2027 → refus (5) ; 14→16 juil. → refus (3, la nuit du 15 est haute) ; 20→23 déc. → accepté.

### 3.2 B — Remises, taxe, acompte (R8–R12)

- [ ] **R8 — remise de longue durée** sur le **sous-total** : 10 % dès 7 nuits, 15 % dès 14 nuits.
- [ ] **R9 — remise de fidélité** : 5 % à partir de 2 séjours terminés, 8 % à partir de 5. **Non applicable** si au moins une nuit du séjour est de haute saison. Comptage en base :

```sql
SELECT COUNT(*) FROM reservation
WHERE lower(trim(email)) = lower(trim(:email))
  AND statut = 'CONFIRMEE' AND depart <= :jour;
```

- Un séjour terminé = `CONFIRMEE` et `depart <= jour` ; les annulés et les futurs ne comptent pas. Courriel insensible à la casse et aux espaces.

- [ ] **R10 — non cumul** : on garde le **pourcentage le plus fort** ; en cas d'égalité, la remise de longue durée gagne. `remise = intdiv($sousTotal * $pct + 50, 100)`.
- [ ] **R11 — taxe** : `2000 * adultes * min($nbNuits, 7)` ; enfants exonérés, taxe **jamais remisée**, payable sur place. Combien que le séjour dure 14 nuits, on plafonne à 7 nuits (question 4).
- [ ] **R12 — acompte** : 30 % du **net**, arrondi au **millier supérieur**, plafonné au net. Si `ecartJours(jour, arrivee) < 7` → **net entier** exigé.

```php
$remise = intdiv($sousTotal * $pourcentage + 50, 100); // 0,5 vers le haut
$net    = $sousTotal - $remise;
$taxe   = 2000 * $adultes * min($nbNuits, 7);
$total  = $net + $taxe;
$acompte = Dates::ecartJours($jour, $arrivee) < 7
    ? $net
    : min($net, intdiv(intdiv($net * 30 + 50, 100) + 999, 1000) * 1000);
```

**Explication des questions 3 et 4** (à rédiger dans `NOTES.md`) :

- **Q3** : « non cumulable » (R10) = les deux remises existent mais on n'en garde qu'une (cas C : 10 % et 8 % → 10 %) ; « non applicable » (R9) = la remise n'existe même pas, on ne la calcule pas (cas E : haute saison → 0 % de fidélité).
- **Q4** : la taxe est comptée sur les **7 premières nuits seulement**, quel que soit le nombre total de nuits (14 nuits × 2 adultes → 14 000 au lieu de 28 000 si on ne plafonnait pas).

### 3.3 assemblage du devis et de la route

- [ ] Compléter `POST /devis` : après les contrôles du niveau 1, ajouter R7 puis le calcul ; remplir `resultat` :
  - `lignes` : nombre de nuits, sous-total, remise (type et %), net, taxe, total, acompte ;
  - `detail` : une paire `[nuit, prix]` par nuit ;
  - `reservable = true` uniquement si aucune erreur (le bouton « Réserver » apparaît alors).
- [ ] Vérifier le formatage des montants dans la vue (déjà prévu : `number_format` + « Ar »).

### 3.4 Jeux d'essai — niveau 2 (jour simulé `2026-12-18`, 2 adultes sauf indication)

- [ ] A : Vanille 4→7 fév. 2027, inconnu → 3 nuits, 612 000, aucune remise, net 612 000, taxe 12 000, acompte 184 000.
- [ ] B : Vanille 8→15 fév., inconnu → 7 nuits, 1 332 000, longue durée 10 % = 133 200, net 1 198 800, taxe 28 000, acompte 360 000.
- [ ] C : idem B avec `faly@exemple.mg` → même résultat (10 % bat 8 %).
- [ ] D : Vanille 8→13 fév., `faly@exemple.mg`, 3 adultes + 1 enfant → fidélité 8 % = 74 880, net 861 120, taxe 30 000, acompte 259 000.
- [ ] D2 : idem avec `rakoto@exemple.mg` → fidélité 5 % = 46 800, net 889 200, taxe 20 000, acompte 267 000.
- [ ] E : Vanille 13→18 juil., `faly@exemple.mg` → haute saison, aucune remise, net 1 350 000, taxe 20 000, acompte 405 000.
- [ ] F : Baobab 1er→15 mars, inconnu → 14 nuits, 3 700 000, 15 % = 555 000, net 3 145 000, taxe 28 000, acompte 944 000.
- [ ] G : Baobab 1er→11 mars, jour `2027-02-26` → net 2 340 000, acompte = **net entier** (arrivée dans 3 jours).
- [ ] H : Vanille 28 déc. 2027→3 janv. 2028, 2 adultes + 2 enfants → 6 nuits, 1 728 000, taxe 24 000, acompte 519 000.

### 3.5 Clôture du niveau 2

- [ ] `NOTES.md` : Q3 et Q4 rédigées.
- [ ] Commits par tâche + lignes dans les journaux (hash, jeu d'essai vérifié).
- [ ] Relecture croisée (vérifier surtout l'accord sur les noms de méthodes et l'ordre de calcul).
- [ ] `git tag niveau-2` puis `git push --tags`.

---

## 4. Niveau 3 — Annulation et réservation sûre

> « Plus jamais deux clients sur le même bungalow à la même seconde. » La disponibilité et l'insertion doivent se faire dans **une seule transaction verrouillée dès le début**.

### 4.1 B — Réservation sûre (R15)

- [ ] Créer `src/Reservation.php` avec `enregistrer(PDO $db, array $d, string $jour, array $devis): int`.
- [ ] La route `POST /reserver` **refait tous les contrôles et le calcul du devis** (ne jamais faire confiance aux champs cachés du formulaire) : `Demande::valid()`, `Sejour::minimumNuits()`, `Disponibilite::estLibre()`, `Devis::calculer()`.
- [ ] Transaction : **`$db->exec('BEGIN IMMEDIATE')`** (PDO::beginTransaction() émet un `BEGIN` *deferred* : le verrou d'écriture n'est pris qu'au moment de l'insertion, ce qui laisse une fenêtre au concurrent). `COMMIT` en succès, `ROLLBACK` en cas d'erreur **et** si la disponibilité échoue. **Toute sortie** doit fermer la transaction (utiliser un drapeau `$ouverte` + `finally` ou `catch`).

```php
$db->exec('BEGIN IMMEDIATE');
$ouverte = true;
try {
    if (!Disponibilite::estLibre($db, $id, $arrivee, $depart)) {
        $db->exec('ROLLBACK'); $ouverte = false;
        return ['Réservation refusée : bungalow occupé.'];
    }
    $insert = $db->prepare('INSERT INTO reservation
        (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
         statut, net, taxe, verse, cree_le)
        VALUES (:id, :nom, :email, :a, :d, :ad, :en,
                \'CONFIRMEE\', :net, :taxe, :verse, :jour)');
    $insert->execute([...]); // net, taxe et acompte ("versé") du devis
    $idReservation = (int) $db->lastInsertId();
    $db->exec('COMMIT'); $ouverte = false;
    return $idReservation;
} catch (Throwable $e) {
    if ($ouverte) $db->exec('ROLLBACK');
    throw $e;
}
```

- [ ] Enregistrer `net`, `taxe`, `verse = acompte`, `cree_le = jour`, `statut = 'CONFIRMEE'`.
- [ ] Afficher un `message` de confirmation avec le numéro de réservation.

**Explication (Question 7)** : sans verrou, la séquence est « A vérifie libre → B vérifie libre → A insère → B insère » : les deux voient le même créneau libre. `BEGIN IMMEDIATE` prend le verrou d'écriture **dès le début**, donc B attend que A ait committé avant de pouvoir vérifier ; il voit alors la réservation de A et refuse.

### 4.2 B — Preuve de concurrence : `concurrence.php`

- [ ] Écrire un script `concurrence.php` à la racine qui ouvre **deux connexions PDO** sur le même fichier SQLite.
- [ ] (a) Monte le scénario sans verrou : les deux connexions vérifient la disponibilité puis insèrent → montrer que la double réservation passe.
- [ ] (b) Refaire avec la méthode protégée (`BEGIN IMMEDIATE`) → la seconde demande est refusée / attend le commit.
- [ ] Repartir d'une base neuve entre les deux démonstrations (supprimer `data/bungalows.sqlite`) pour que le test soit lisible.
- [ ] Noter la sortie du script dans `NOTES.md` (section « bogue instructif » ou cas limite).

### 4.3 A — Annulation (R13, R14)

- [ ] **Avant de coder**, remplir la table de décision dans `NOTES.md` (une ligne par palier, deux saisons) :

| Jours avant l'arrivée             | Hors haute saison | Arrivée en haute saison |
| ---------------------------------- | ----------------- | ------------------------ |
| ≥ 14 (≥ 28)                      | 0 %               | 0 %                      |
| 7–13 (14–27)                     | 30 %              | 30 %                     |
| 2–6 (4–13)                       | 70 %              | 70 %                     |
| 0–1 (0–3) ou arrivée dépassée | 100 %             | 100 %                    |

- [ ] Route `POST /annuler/@id` : récupérer `$id` (paramètre de route Flight) et `jour` (date d'annulation simulée).
- [ ] **Refus** : réservation inconnue ; déjà `ANNULEE` ; `jour >= depart` (séjour terminé).
- [ ] **R14** : doubler les seuils uniquement si la **nuit d'arrivée** est de haute saison (`Tarif::saison($arrivee) === 150`), pas le reste du séjour.
- [ ] Calcul : `penalite = intdiv($net * $pct + 50, 100)`, `remboursement = max(0, verse - penalite)`, `reste = max(0, penalite - verse)`.
- [ ] **Suppression logique** : `UPDATE reservation SET statut='ANNULEE', penalite=:p, remboursement=:r, annulee_le=:jour WHERE id=:id AND statut='CONFIRMEE'`. Jamais de `DELETE`.
- [ ] Après annulation, le bungalow redevient libre (la disponibilité ne compte que `CONFIRMEE`) → vérifier qu'on peut recréer le même séjour.

```php
$j = Dates::ecartJours($jour, $reservation['arrivee']); // négatif si arrivée dépassée
$haute = Tarif::saison($reservation['arrivee']) === 150;
if ($haute) {
    $pct = $j >= 28 ? 0 : ($j >= 14 ? 30 : ($j >= 4 ? 70 : 100));
} else {
    $pct = $j >= 14 ? 0 : ($j >= 7 ? 30 : ($j >= 2 ? 70 : 100));
}
```

**Explications à rédiger dans `NOTES.md`** :

- **Q5** : 14 juillet = saison moyenne → seuils normaux, 13 jours tombe dans 7–13 → 30 % ; 15 juillet = haute saison → seuils doublés, 13 jours tombe dans 4–13 → 70 %. Ce sont les seuils qui changent, pas le pourcentage.
- **Q6** : `DELETE` ferait perdre la pénalité / le remboursement (et la date d'annulation, le montant versé, l'historique client) : la gérante ne pourrait ni justifier le règlement, ni prouver l'annulation.
- **Q7** : voir §4.1.

### 4.4 Jeux d'essai — niveau 3

- [ ] Base neuve avant chaque série. Rakoto Ylang 10→14 janv. 2027 (net 456 000, versé 137 000) :
  - annulé le 27 déc. 2026 → 14 jours, 0 %, remb. 137 000, dû 0 ;
  - le 3 janv. 2027 → 7 jours, 30 % = 136 800, remb. 200, dû 0 ;
  - le 5 janv. 2027 → 5 jours, 70 % = 319 200, remb. 0, dû 182 200.
- [ ] Haute saison : créer Vanille 10→15 août 2027 (jour 2026-12-18, net 1 458 000, taxe 20 000, acompte 438 000), puis annuler :
  - 13 juil. → 28 jours → 0 %, remb. 438 000 ;
  - 28 juil. → 13 jours → 70 % = 1 020 600, dû 582 600 ;
  - 6 août → 4 jours → 70 %, dû 582 600 ;
  - 7 août → 3 jours → 100 % = 1 458 000, dû 1 020 000.
- [ ] Refus : annuler deux fois la même réservation ; annuler à/from la date de départ.
- [ ] Après annulation, recréer le même séjour → accepté ; réserver deux fois de suite → 2e refusé.
- [ ] Vérifier que les séjours terminés (R9) ne comptent pas s'ils sont annulés ou futurs.

### 4.5 Clôture du niveau 3

- [ ] `NOTES.md` : table de décision, Q5, Q6, Q7 rédigées.
- [ ] Commits + lignes de journaux + relecture croisée.
- [ ] `git tag niveau-3` puis `git push --tags`.

---

## 5. Livraison — checklist finale

### 5.1 Contenu attendu dans le dépôt public

- [ ] Code complet : routes dans `public/index.php`, classes dans `src/`.
- [ ] `concurrence.php` à la racine.
- [ ] `NOTES.md` complété : répartition, architecture, **au moins 5 cas limites** (exigence / cas / décision / vérification), table de décision de l'annulation, **réponses aux questions 1 à 7**, un bogue instructif.
- [ ] Deux journaux de bord (`journal/journal-ETU3967.md`, `journal/journal-ETU3970.md`) : date/heure, niveau, tâche, hash, jeu d'essai, relectures croisées, étiquettes.
- [ ] Deux journaux IA (`journal/journal-ia-ETU3967.md`, `journal/journal-ia-ETU3970.md`) : chaque échange qui a influencé le code, modifications, vérification, hash ; bilan personnel ; cases de déclaration cochées.
- [ ] Quatre captures d'écran : un devis, un refus, une réservation, une annulation.
- [ ] Vérifier le dépôt en navigation privée, sans connexion : tout est public et tous les commits/tags sont poussés (`git push`, `git push --tags`).

### 5.2 Point d'attention repéré

- [ ] Le second journal IA s'appelle actuellement `journal/modele-journal-ia-ETU3970.md` ; le sujet attend `journal/journal-ia-ETU3970.md`. Le renommer (via `git mv`) avant la livraison.

### 5.3 Vérification finale

- [ ] `composer install` puis `php -S localhost:8000 -t public`.
- [ ] Supprimer `data/bungalows.sqlite` pour repartir d'une base neuve et rejouer les jeux d'essai du niveau 3.
- [ ] Chaque membre peut expliquer **tout** le code livré en séance (objectif des journaux IA).

---

## 6. Commandes utiles

```bash
composer install
php -S localhost:8000 -t public          # http://localhost:8000

# Base neuve
rm -f data/bungalows.sqlite

# Un essai complet
curl -s -X POST http://localhost:8000/devis \
  -d 'id_bungalow=2&nom_client=Test&email=test@exemple.mg&arrivee=2027-02-08&depart=2027-02-15&adultes=2&enfants=0&jour=2026-12-18'

# Git : un commit par tâche, puis journal, puis tag de fin de niveau
git add -A && git commit -m "Ajout du contrôle de capacité"
git log --oneline                        # hash à recopier (7 caractères)
git tag niveau-1
git push && git push --tags
```
