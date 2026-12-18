<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarif
{
    private const JOUR_VENDREDI = 5;
    private const JOUR_SAMEDI = 6;
    private const MAJORATION_WEEKEND = 120;
    private const MAJORATION_NORMALE = 100;
    private const DIVISEUR_PRIX = 10000;

    /** R5 : coefficient de saison selon la nuit (100, 120 ou 150). */
    public static function saison(string $nuit): int
    {
        $md = substr($nuit, 5); // "MM-JJ"
        $haute = 150;
        $moyenne = 120;
        $basse = 100;

        // Haute : 15/07 → 15/09  OU  15/12 → 05/01 (chevauche l'année)
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return $haute;
        }

        // Moyenne : 01/05 → 14/07  OU  16/09 → 30/11
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return $moyenne;
        }

        return $basse;
    }

    /** R6 : vrai pour les nuits du vendredi et du samedi. */
    public static function estWeekEnd(string $nuit): bool
    {
        $jour = (int) Dates::lire($nuit)->format('N'); // 1=lundi ... 7=dimanche
        return $jour === self::JOUR_VENDREDI || $jour === self::JOUR_SAMEDI;
    }

    /** R6 : prix d'une nuit arrondi à l'ariary le plus proche. */
    public static function prixNuit(string $nuit, int $prixBase): int
    {
        $saison = self::saison($nuit);
        $weekEnd = self::estWeekEnd($nuit) ? self::MAJORATION_WEEKEND : self::MAJORATION_NORMALE;
        $moitieDiviseur = intdiv(self::DIVISEUR_PRIX, 2);

        return intdiv($prixBase * $saison * $weekEnd + $moitieDiviseur, self::DIVISEUR_PRIX);
    }
}