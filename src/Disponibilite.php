<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Contrôle de disponibilité (R2) : une période [arrivee, depart) est libre
 * pour un bungalow si aucune réservation CONFIRMEE et aucune période de
 * fermeture ne partage au moins une nuit avec elle.
 *
 * Deux périodes [a1, d1) et [a2, d2) se chevauchent ssi a1 < d2 et a2 < d1 :
 * un départ le jour J et une arrivée le jour J ne se chevauchent pas
 * (la nuit du jour de départ n'existe pas).
 */
final class Disponibilite
{
    /**
     * Retourne true si le séjour [arrivee, depart) est libre pour le bungalow.
     *
     * $ignoreId : id d'une réservation à laisser de côté (null = aucune).
     *   Utile pour réévaluer un séjour existant : la réservation en cours
     *   ne doit pas bloquer sa propre période.
     *
     * Précondition : arrivee et depart sont de vraies dates (AAAA-MM-JJ)
     * avec depart > arrivee ; la validation R1 est faite par Demande::valid()
     * avant cet appel.
     */
    public static function estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignoreId = null): bool
    {
        return self::compterConflits($db, $idBungalow, $arrivee, $depart, $ignoreId) === 0;
    }

    /**
     * Nombre de lignes en conflit (réservations CONFIRMEE et fermetures)
     * pour le bungalow donné, sur la période [arrivee, depart).
     */
    public static function compterConflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignoreId = null): int
    {
        $sql = "
                SELECT COUNT(*) AS n FROM (
                    SELECT 1 AS ligne FROM reservation r
                     WHERE r.statut = 'CONFIRMEE'
                       AND r.id_bungalow = :id_bungalow
                       AND :arrivee < r.depart
                       AND r.arrivee < :depart
                       AND (:ignoreId IS NULL OR r.id <> :ignoreId)
                    UNION ALL
                    SELECT 1 AS ligne FROM fermeture f
                     WHERE f.id_bungalow = :id_bungalow
                       AND :arrivee < f.fin
                       AND f.debut < :depart
                ) AS conflits
                ;";

        $params = [
            'id_bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
            'ignoreId' => $ignoreId,
        ];

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function prochaineArriveeLibre(PDO $db, int $idBungalow, int $nbNuits, string $debut): ?string
    {
        if (Dates::lire($debut) === null || $nbNuits < 1) {
            return null; // ou gérer en erreur
        }

        $limite = Dates::ajouter($debut, 365);

        for ($arrivee = $debut; $arrivee <= $limite; $arrivee = Dates::ajouter($arrivee, 1)) {
            $depart = Dates::ajouter($arrivee, $nbNuits);
            if (Disponibilite::estLibre($db, $idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }
        }

        return null; // => afficher "aucune"
    }   
}
