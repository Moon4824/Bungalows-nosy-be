<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    /**
     * Enregistre une réservation de façon sûre (transaction BEGIN IMMEDIATE).
     *
     * @param array $d     demande (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants)
     * @param array $devis résultat de Devis::calculer() (doit contenir net, taxe, acompte)
     * @return int|array<int,string> id de réservation en succès, ou liste d'erreurs
     */
    public static function enregistrer(PDO $db, array $d, string $jour, array $devis): int|array
    {
        $db->exec('BEGIN IMMEDIATE');
        $ouverte = true;
        try {
            if (!Disponibilite::estLibre($db, (int) $d['id_bungalow'], $d['arrivee'], $d['depart'])) {
                $db->exec('ROLLBACK');
                $ouverte = false;
                return ['Réservation refusée : le bungalow est indisponible sur ces dates.'];
            }

            $stmt = $db->prepare('INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
                VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                        \'CONFIRMEE\', :net, :taxe, :verse, :cree_le)');
            $stmt->execute([
                'id_bungalow' => (int) $d['id_bungalow'],
                'nom_client' => (string) $d['nom_client'],
                'email' => (string) $d['email'],
                'arrivee' => (string) $d['arrivee'],
                'depart' => (string) $d['depart'],
                'adultes' => (int) $d['adultes'],
                'enfants' => (int) $d['enfants'],
                'net' => (int) $devis['net'],
                'taxe' => (int) $devis['taxe'],
                'verse' => (int) $devis['acompte'],
                'cree_le' => $jour,
            ]);

            $idReservation = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $ouverte = false;
            return $idReservation;
        } catch (Throwable $e) {
            if ($ouverte) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}
