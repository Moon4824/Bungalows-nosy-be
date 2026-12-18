<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Remises (R8 à R10). Les remises ne se cumulent pas : on garde la plus forte.
 * En cas d'égalité de pourcentage, la remise de longue durée l'emporte.
 */
final class Remise
{
    /**
     * Pourcentage de remise applicable pour ce séjour.
     *
     * @param int $nbNuits     nombre de nuits du séjour
     * @param int $nbTermines  nombre de séjours terminés du client (R9)
     * @param bool $hauteSaison true si au moins une nuit du séjour est de haute saison (R9 : la fidélité ne s'applique pas alors)
     */
    public static function pourcentage(int $nbNuits, int $nbTermines, bool $hauteSaison): int
    {
        // R8 : remise de longue durée (10 % dès 7 nuits, 15 % dès 14 nuits)
        $pct = 0;
        if ($nbNuits >= 14) {
            $pct = 15;
        } elseif ($nbNuits >= 7) {
            $pct = 10;
        }

        // R9 : remise de fidélité (5 % à partir de 2 séjours terminés, 8 % à partir de 5)
        // mais elle ne s'applique pas si le séjour contient une nuit de haute saison.
        if (!$hauteSaison) {
            if ($nbTermines >= 5) {
                $pct = max($pct, 8);
            } elseif ($nbTermines >= 2) {
                $pct = max($pct, 5);
            }
        }

        return $pct;
    }
}
