<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Remises (R8 à R10). Les remises ne se cumulent pas : on garde la plus forte.
 * En cas d'égalité de pourcentage, la remise de longue durée l'emporte.
 */
final class Remise
{
    /**
     * R8 : pourcentage de remise de longue durée.
     */
    public static function dureePourcentage(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        if ($nbNuits >= 7) {
            return 10;
        }
        return 0;
    }

    /**
     * R9 : pourcentage de remise de fidélité.
     * Non applicable si au moins une nuit du séjour est de haute saison.
     */
    public static function fidelitePourcentage(int $nbTermines, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }
        if ($nbTermines >= 5) {
            return 8;
        }
        if ($nbTermines >= 2) {
            return 5;
        }
        return 0;
    }

    /**
     * R10 : pourcentage retenu (le plus fort). En cas d'égalité, la durée l'emporte.
     */
    public static function pourcentage(int $nbNuits, int $nbTermines, bool $hauteSaison): int
    {
        $duree = self::dureePourcentage($nbNuits);
        $fidelite = self::fidelitePourcentage($nbTermines, $hauteSaison);
        return max($duree, $fidelite);
    }

    /**
     * Libellé du type de remise retenue (pour l'affichage du devis).
     */
    public static function type(int $nbNuits, int $nbTermines, bool $hauteSaison): string
    {
        $duree = self::dureePourcentage($nbNuits);
        $fidelite = self::fidelitePourcentage($nbTermines, $hauteSaison);
        if ($duree === 0 && $fidelite === 0) {
            return 'aucune';
        }
        if ($duree >= $fidelite) {
            return 'longue durée';
        }
        return 'fidélité';
    }

    /**
     * Montant de la remise (arrondi à l'ariary le plus proche, 0,5 vers le haut).
     */
    public static function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }

    /**
     * R9 : nombre de séjours terminés (CONFIRMEE, depart <= jour) pour un email.
     */
    public static function compterTermines(PDO $db, string $email, string $jour): int
    {
        if (trim($email) === '') {
            return 0;
        }
        $sql = "SELECT COUNT(*) FROM reservation
WHERE lower(trim(email)) = lower(trim(:email))
  AND statut = 'CONFIRMEE' AND depart <= :jour";
        $stmt = $db->prepare($sql);
        $stmt->execute(['email' => $email, 'jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }
}
