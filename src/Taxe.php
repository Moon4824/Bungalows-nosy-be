<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Taxe de séjour (R11) : 2 000 Ar par adulte et par nuit,
 * comptée sur les 7 premières nuits seulement.
 * Les enfants sont exonérés. La taxe n'est jamais remise.
 */
final class Taxe
{
    private const PRIX_PAR_ADULTE_PAR_NUIT = 2000;
    private const NB_NUITS_COMPUTES = 7;

    /**
     * @param int $nbNuits nombre de nuits du séjour
     * @param int $adultes nombre d'adultes (les enfants sont exonérés)
     */
    public static function calculer(int $nbNuits, int $adultes): int
    {
        return self::PRIX_PAR_ADULTE_PAR_NUIT * $adultes * min($nbNuits, self::NB_NUITS_COMPUTES);
    }
}
