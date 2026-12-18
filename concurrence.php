<?php
declare(strict_types=1);

/**
 * Démonstration du bogue de concurrence (niveau 3, R15).
 * Lancez : php concurrence.php
 */

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;

$racine = __DIR__;
$cheminDb = $racine . '/data/bungalows.sqlite';

function ouvrirConnexion(string $cheminDb): PDO
{
    $db = new PDO('sqlite:' . $cheminDb);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function resetBase(string $racine, string $cheminDb): void
{
    if (file_exists($cheminDb)) {
        unlink($cheminDb);
    }
    // Recrée la base avec le schéma + seed
    Base::ouvrir();
}

function compterReservations(PDO $db, int $idBungalow, string $arrivee, string $depart): int
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM reservation WHERE id_bungalow = :id AND statut = 'CONFIRMEE' AND arrivee = :a AND depart = :d");
    $stmt->execute(['id' => $idBungalow, 'a' => $arrivee, 'd' => $depart]);
    return (int) $stmt->fetchColumn();
}

$idBungalow = 2; // Vanille
$arrivee = '2027-04-10';
$depart = '2027-04-13';
$jour = '2026-12-18';

echo "=== Démonstration concurrence (même bungalow, mêmes dates) ===\n";
echo "Bungalow: Vanille (id=2), séjour: $arrivee -> $depart\n\n";

echo "--- (a) SANS verrou (interleaving) ---\n";
resetBase($racine, $cheminDb);
$a = ouvrirConnexion($cheminDb);
$b = ouvrirConnexion($cheminDb);

// Les deux vérifient la disponibilité (les deux voient libre)
$aLibre = Disponibilite::estLibre($a, $idBungalow, $arrivee, $depart);
$bLibre = Disponibilite::estLibre($b, $idBungalow, $arrivee, $depart);
echo "A voit libre ? " . ($aLibre ? 'oui' : 'non') . "\n";
echo "B voit libre ? " . ($bLibre ? 'oui' : 'non') . "\n";

// Les deux insèrent (sans transaction protectrice)
$insA = $a->prepare("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (:id, 'Client A', 'a@exemple.mg', :a, :d, 2, 0, 'CONFIRMEE', 1000, 0, 0, :jour)");
$insA->execute(['id' => $idBungalow, 'a' => $arrivee, 'd' => $depart, 'jour' => $jour]);
echo "A insère la réservation (id=" . $a->lastInsertId() . ")\n";

$insB = $b->prepare("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (:id, 'Client B', 'b@exemple.mg', :a, :d, 2, 0, 'CONFIRMEE', 1000, 0, 0, :jour)");
$insB->execute(['id' => $idBungalow, 'a' => $arrivee, 'd' => $depart, 'jour' => $jour]);
echo "B insère la réservation (id=" . $b->lastInsertId() . ")\n";

$total = compterReservations(ouvrirConnexion($cheminDb), $idBungalow, $arrivee, $depart);
echo "Réservations CONFIRMEE sur ce créneau : $total  <-- DOUBLE RÉSERVATION (bug)\n\n";

echo "--- (b) AVEC verrou BEGIN IMMEDIATE ---\n";
resetBase($racine, $cheminDb);
$a = ouvrirConnexion($cheminDb);
$b = ouvrirConnexion($cheminDb);
$b->setAttribute(PDO::ATTR_TIMEOUT, 0); // échoue tout de suite si verrouillé

$a->exec('BEGIN IMMEDIATE');
echo "A : BEGIN IMMEDIATE (verrou d'écriture pris)\n";

$aLibre = Disponibilite::estLibre($a, $idBungalow, $arrivee, $depart);
echo "A voit libre ? " . ($aLibre ? 'oui' : 'non') . "\n";
$insA = $a->prepare("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (:id, 'Client A', 'a@exemple.mg', :a, :d, 2, 0, 'CONFIRMEE', 1000, 0, 0, :jour)");
$insA->execute(['id' => $idBungalow, 'a' => $arrivee, 'd' => $depart, 'jour' => $jour]);
echo "A insère (pas encore commit)\n";

try {
    $b->exec('BEGIN IMMEDIATE');
    echo "B : BEGIN IMMEDIATE réussi (inattendu)\n";
    $b->exec('ROLLBACK');
} catch (Throwable $e) {
    echo "B : BEGIN IMMEDIATE refusé -> " . $e->getMessage() . "\n";
}

$a->exec('COMMIT');
echo "A : COMMIT\n";

// Maintenant B peut réessayer proprement
$b2 = ouvrirConnexion($cheminDb);
$b2->exec('BEGIN IMMEDIATE');
$bLibre = Disponibilite::estLibre($b2, $idBungalow, $arrivee, $depart);
echo "B (après commit de A) voit libre ? " . ($bLibre ? 'oui' : 'non') . "\n";
if (!$bLibre) {
    $b2->exec('ROLLBACK');
    echo "B : ROLLBACK (refusé, bungalow déjà pris)\n";
} else {
    $b2->exec('COMMIT');
}

$total = compterReservations(ouvrirConnexion($cheminDb), $idBungalow, $arrivee, $depart);
echo "Réservations CONFIRMEE sur ce créneau : $total  <-- UNE SEULE réservation (protégé)\n";

// Remettre une base propre (seed) après la démonstration
resetBase($racine, $cheminDb);
echo "\n(Base réinitialisée avec les données de démonstration.)\n";

