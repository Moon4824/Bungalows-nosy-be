<?php
declare(strict_types=1);

namespace Bungalows;

final class Sejour
{
    /**
     * R7 : nombre minimum de nuits exigé pour ce séjour.
     */
    public static function minimumNuits(array $nuits): int
    {
        $minNuitsDefaut = 1;
        $minNuitsHauteSaison = 3;
        $minNuitsNoel = 5;
        $minimum = $minNuitsDefaut;

        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5);

            $noel = ($md >= '12-24' && $md <= '12-31') || $md === '01-01';
            if ($noel) {
                return $minNuitsNoel;
            }

            if (Tarif::saison($nuit) === 150) {
                $minimum = $minNuitsHauteSaison;
            }
        }

        return $minimum;
    }
}