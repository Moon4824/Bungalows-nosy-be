<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Acompte (R12) : 30 % du net, arrondi au millier supérieur, plafonné au net.
 * Si l'arrivée est à moins de 7 jours de la date du jour, le net entier est exigé.
 */
final class Acompte
{
    private const POURCENTAGE = 30;
    private const DIVISEUR_POURCENT = 100;
    private const MILLIER = 1000;
    private const JOURS_LIMITE = 7;

    /**
     * @param int    $net     montant net du séjour (sous-total moins remise)
     * @param string $jour    date du jour simulée (AAAA-MM-JJ)
     * @param string $arrivee date d'arrivée (AAAA-MM-JJ)
     */
    public static function calculer(int $net, string $jour, string $arrivee): int
    {
        if (Dates::ecartJours($jour, $arrivee) < self::JOURS_LIMITE) {
            return $net;
        }

        $pourcentageNet = intdiv($net * self::POURCENTAGE + intdiv(self::DIVISEUR_POURCENT, 2), self::DIVISEUR_POURCENT);
        $arrondiMillier = intdiv($pourcentageNet + self::MILLIER - 1, self::MILLIER) * self::MILLIER;

        return min($net, $arrondiMillier);
    }
}
